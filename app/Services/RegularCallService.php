<?php

namespace App\Services;

use App\Enums\NeedType;
use App\Enums\UserRole;
use App\Enums\UserType;
use App\Models\Eftkad;
use App\Models\RegularCall;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Regular calls: families flagged "Emergency calls" on an eftekad, called by an assigned servant
 * every few days. Leaders (admins and above, and fathers) assign servants and see every family;
 * a servant sees and logs only the families assigned to them.
 */
class RegularCallService
{
    public function isLeader(User $user): bool
    {
        return $user->hasAnyRole(UserRole::MANAGERS) || (int) $user->type === UserType::FATHER;
    }

    /** Puts the eftekad's family on the list when it is flagged "Emergency calls" (once per family). */
    public function flagFromVisit(Eftkad $eftkad): void
    {
        $needs = array_map('intval', (array) $eftkad->needs);
        if (! in_array(NeedType::EMERGENCY_CALL, $needs, true) || ! $eftkad->membership_code) {
            return;
        }

        $call = RegularCall::firstOrNew(['membership_code' => strtoupper($eftkad->membership_code)]);
        $call->eftkad_id = $eftkad->id;

        if (! $call->exists || $call->status === RegularCall::CLOSED) {
            $call->status = RegularCall::ACTIVE;
            $call->needs_attention = false;
            if ($call->servant_membership_code) {
                $call->next_call_at = today();
            }
        }

        $call->save();
    }

    /**
     * @param  string  $scope   "mine" (assigned to me) or "all" (leaders only)
     * @param  string  $filter  for "all": active, unassigned, due, attention or closed
     */
    public function list(User $user, string $scope, string $filter = 'active'): Collection
    {
        $query = RegularCall::query()->with(['eftkad', 'lastLog']);

        if ($scope === 'all') {
            abort_unless($this->isLeader($user), 403);
            match ($filter) {
                'unassigned' => $query->where('status', RegularCall::ACTIVE)->whereNull('servant_membership_code'),
                'due' => $query->where('status', RegularCall::ACTIVE)->whereDate('next_call_at', '<=', today()),
                'attention' => $query->where('status', RegularCall::ACTIVE)->where('needs_attention', true),
                'closed' => $query->where('status', RegularCall::CLOSED),
                default => $query->where('status', RegularCall::ACTIVE),
            };
        } else {
            $query->where('status', RegularCall::ACTIVE)->where('servant_membership_code', $this->code($user));
        }

        return $query
            ->orderByDesc('needs_attention')
            ->orderByRaw('next_call_at IS NULL')
            ->orderBy('next_call_at')
            ->orderByDesc('id')
            ->get();
    }

    /** Counts for the home card and the nav badge. */
    public function summary(User $user): array
    {
        $active = fn () => RegularCall::query()->where('status', RegularCall::ACTIVE);
        $mine = fn () => $active()->where('servant_membership_code', $this->code($user));

        $summary = [
            'is_leader' => $this->isLeader($user),
            'mine' => $mine()->count(),
            'mine_due' => $mine()->whereDate('next_call_at', '<=', today())->count(),
        ];

        if ($summary['is_leader']) {
            $summary += [
                'unassigned' => $active()->whereNull('servant_membership_code')->count(),
                'attention' => $active()->where('needs_attention', true)->count(),
                'due' => $active()->whereDate('next_call_at', '<=', today())->count(),
            ];
        }

        return $summary;
    }

    public function find($id, User $user): RegularCall
    {
        $call = RegularCall::with(['eftkad', 'lastLog'])->findOrFail($id);
        abort_unless($this->isLeader($user) || $this->isAssigned($call, $user), 403);

        return $call;
    }

    public function assign($id, User $leader, string $servantCode, int $frequencyDays): RegularCall
    {
        abort_unless($this->isLeader($leader), 403);
        $call = RegularCall::findOrFail($id);

        $servantCode = strtoupper($servantCode);
        $newServant = $call->servant_membership_code !== $servantCode;

        if ($newServant || ! $call->next_call_at) {
            // A newly assigned servant starts today.
            $call->next_call_at = today();
        } elseif ($call->frequency_days !== $frequencyDays && $call->last_called_at) {
            $call->next_call_at = $call->last_called_at->copy()->startOfDay()->addDays($frequencyDays);
        }

        $call->fill([
            'servant_membership_code' => $servantCode,
            'frequency_days' => $frequencyDays,
            'assigned_by' => $this->code($leader),
        ])->save();

        return $call->load(['eftkad', 'lastLog']);
    }

    public function logCall($id, User $user, string $outcome, ?string $note): RegularCall
    {
        $call = $this->find($id, $user);
        abort_unless($call->status === RegularCall::ACTIVE && $call->servant_membership_code, 422);

        DB::transaction(function () use ($call, $user, $outcome, $note) {
            $call->logs()->create([
                'called_by' => $this->code($user),
                'outcome' => $outcome,
                'note' => $note,
            ]);

            // No answer: try again tomorrow. Otherwise the next call is one full interval away.
            $call->last_called_at = now();
            $call->next_call_at = $outcome === RegularCall::NO_ANSWER
                ? today()->addDay()
                : today()->addDays($call->frequency_days ?: 7);
            if ($outcome === RegularCall::NEEDS_HELP) {
                $call->needs_attention = true;
            }
            $call->save();
        });

        return $call->load(['eftkad', 'lastLog']);
    }

    public function clearAttention($id, User $leader): RegularCall
    {
        abort_unless($this->isLeader($leader), 403);
        $call = RegularCall::findOrFail($id);
        $call->update(['needs_attention' => false]);

        return $call->load(['eftkad', 'lastLog']);
    }

    public function setStatus($id, User $leader, string $status): RegularCall
    {
        abort_unless($this->isLeader($leader), 403);
        $call = RegularCall::findOrFail($id);

        $call->status = $status;
        if ($status === RegularCall::CLOSED) {
            $call->needs_attention = false;
        } elseif ($call->servant_membership_code) {
            $call->next_call_at = today();
        }
        $call->save();

        return $call->load(['eftkad', 'lastLog']);
    }

    public function logs($id, User $user): Collection
    {
        return $this->find($id, $user)->logs()->limit(100)->get();
    }

    protected function isAssigned(RegularCall $call, User $user): bool
    {
        $code = $this->code($user);

        return $code !== '' && $call->servant_membership_code === $code;
    }

    protected function code(User $user): string
    {
        return strtoupper((string) $user->membership_code);
    }
}
