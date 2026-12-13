<?php

namespace App\Repository;

use App\Enums\BoolType;
use App\Enums\UserRole;
use App\Models\Eftkad;
use App\Models\User;
use Carbon\Carbon;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class EftkadRepository
{
    public function __construct(protected Eftkad $model) {}

    public const DEFAULT_PER_PAGE = 10;

    public const MAX_PER_PAGE = 50;

    /**
     * @param  array{father?: ?string, servant?: ?string, type?: ?string, date?: ?string, date_from?: ?string, date_to?: ?string}  $filters
     */
    public function index(array $filters = [], int $perPage = self::DEFAULT_PER_PAGE, ?User $viewer = null): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));

        return $this->filtered($filters, $viewer)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /**
     * Counts over every visit matching the filters (not just one page): how many need follow-up
     * and how many fall in the current calendar month.
     *
     * @return array{follow_up_count: int, this_month_count: int}
     */
    public function stats(array $filters = [], ?User $viewer = null): array
    {
        $row = $this->filtered($filters, $viewer)->toBase()
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN need_eftkad_by_father = '1' OR need_eftkad_from_meeting = '1' THEN 1 ELSE 0 END), 0) AS follow_up_count,"
                .' COALESCE(SUM(CASE WHEN date BETWEEN ? AND ? THEN 1 ELSE 0 END), 0) AS this_month_count',
                [now()->startOfMonth(), now()->endOfMonth()],
            )
            ->first();

        return [
            'follow_up_count' => (int) $row->follow_up_count,
            'this_month_count' => (int) $row->this_month_count,
        ];
    }

    /** The visits this viewer may see, narrowed by the list filters. */
    protected function filtered(array $filters, ?User $viewer): Builder
    {
        return $this->visibleTo($viewer)
            ->when($filters['father'] ?? null, fn (Builder $q, $v) => $q->where('father_membership_code', $v))
            ->when($filters['servant'] ?? null, fn (Builder $q, $v) => $q->where('servant_membership_code', $v))
            ->when($filters['type'] ?? null, fn (Builder $q, $v) => $q->where('type', (int) $v))
            ->when($filters['date'] ?? null, fn (Builder $q, $v) => $this->applyDateFilter($q, trim($v)))
            ->when($this->parseDay($filters['date_from'] ?? null), fn (Builder $q, Carbon $d) => $q->where('date', '>=', $d->startOfDay()))
            ->when($this->parseDay($filters['date_to'] ?? null), fn (Builder $q, Carbon $d) => $q->where('date', '<=', $d->endOfDay()));
    }

    /**
     * Admins, superadmins and owners see every visit; everyone else only the visits they are
     * the assigned father or servant of, or that were shared with them.
     */
    protected function visibleTo(?User $viewer): Builder
    {
        $query = $this->model->query();

        if ($viewer && $viewer->hasAnyRole(UserRole::MANAGERS)) {
            return $query;
        }

        $code = $viewer?->membership_code;

        return $query->where(fn (Builder $q) => $code
            ? $q->where('father_membership_code', $code)
                ->orWhere('servant_membership_code', $code)
                ->orWhereHas('shares', fn (Builder $s) => $s->where('membership_code', $code))
            : $q->whereRaw('1 = 0'));
    }

    /** d-m-Y (the format the API speaks) to a Carbon day, or null when empty/invalid. */
    protected function parseDay(?string $value): ?Carbon
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        try {
            $day = Carbon::createFromFormat('!d-m-Y', $value);
        } catch (InvalidFormatException) {
            return null;
        }

        return $day && $day->format('d-m-Y') === $value ? $day : null;
    }

    /**
     * Complete day (12-10-2023), month (10-2023) or year (2023) become index-friendly
     * range scans; anything else falls back to a substring match on the d-m-Y text.
     */
    protected function applyDateFilter(Builder $query, string $value): void
    {
        $range = null;

        if (preg_match('/^(\d{1,2})-(\d{1,2})-(\d{4})$/', $value, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            $start = Carbon::create((int) $m[3], (int) $m[2], (int) $m[1])->startOfDay();
            $range = [$start, $start->copy()->endOfDay()];
        } elseif (preg_match('/^(\d{1,2})-(\d{4})$/', $value, $m) && (int) $m[1] >= 1 && (int) $m[1] <= 12) {
            $start = Carbon::create((int) $m[2], (int) $m[1], 1)->startOfDay();
            $range = [$start, $start->copy()->endOfMonth()];
        } elseif (preg_match('/^\d{4}$/', $value)) {
            $start = Carbon::create((int) $value, 1, 1)->startOfDay();
            $range = [$start, $start->copy()->endOfYear()];
        }

        if ($range) {
            $query->whereBetween('date', $range);

            return;
        }

        $like = '%'.addcslashes($value, '\%_').'%';
        $query->whereRaw("DATE_FORMAT(date, '%d-%m-%Y') LIKE ?", [$like]);
    }

    public function find($id)
    {
        return $this->model->find($id);
    }

    public function show($id, ?User $viewer = null)
    {
        return $this->visibleTo($viewer)->whereKey($id)->first();
    }

    /** Visits that belong to this person: assigned to them as father/servant, or shared with them. */
    protected function mine(string $code): Builder
    {
        return $this->model->query()->where(fn (Builder $q) => $q
            ->where('father_membership_code', $code)
            ->orWhere('servant_membership_code', $code)
            ->orWhereHas('shares', fn (Builder $s) => $s->where('membership_code', $code)));
    }

    /**
     * The home page: what is new to this person (assigned to or shared with them and not opened yet)
     * and their most recent visits.
     *
     * @return array{new: Collection, recent: Collection}
     */
    public function home(User $viewer, int $newLimit = 20, int $recentLimit = 5): array
    {
        $code = strtoupper((string) $viewer->membership_code);

        $new = $this->mine($code)
            ->whereDoesntHave('seen', fn (Builder $s) => $s->where('membership_code', $code))
            ->with('shares')
            ->orderByDesc('id')
            ->limit($newLimit)
            ->get()
            ->each(function (Eftkad $e) use ($code) {
                $assigned = $e->father_membership_code === $code || $e->servant_membership_code === $code;
                $e->setAttribute('new_reason', $assigned ? 'assigned' : 'shared');
            });

        $recent = $this->mine($code)->orderByDesc('date')->orderByDesc('id')->limit($recentLimit)->get();

        return ['new' => $new, 'recent' => $recent];
    }

    public function markSeen(Eftkad $eftkad, string $code): void
    {
        $eftkad->seen()->firstOrCreate(['membership_code' => strtoupper($code)]);
    }

    /**
     * Gives each code access to the visit; people who already have a share are left alone, and
     * sharing with yourself is ignored. A new share is "new" for the person it goes to, even if
     * they had opened the visit before, so their seen mark is cleared.
     */
    public function share(Eftkad $eftkad, array $codes, string $sharedBy): void
    {
        $sharer = strtoupper($sharedBy);
        $codes = collect($codes)
            ->map(fn ($code) => strtoupper($code))
            ->unique()
            ->reject(fn ($code) => $code === $sharer)
            ->values();

        if ($codes->isEmpty()) {
            return;
        }

        // Fixed number of queries regardless of how many codes are shared.
        $existing = $eftkad->shares()
            ->whereIn('membership_code', $codes)
            ->pluck('membership_code')
            ->map(fn ($code) => strtoupper($code));

        $new = $codes->diff($existing)->values();

        if ($new->isEmpty()) {
            return;
        }

        $now = now();
        $eftkad->shares()->getRelated()->newQuery()->insertOrIgnore(
            $new->map(fn ($code) => [
                'eftkad_id' => $eftkad->id,
                'membership_code' => $code,
                'shared_by' => $sharedBy,
                'created_at' => $now,
                'updated_at' => $now,
            ])->all()
        );

        // Newly shared visits should show up as unseen for their new recipients.
        $eftkad->seen()->whereIn('membership_code', $new)->delete();
    }

    public function unshare(Eftkad $eftkad, string $code): void
    {
        $eftkad->shares()->where('membership_code', strtoupper($code))->delete();
    }

    public function create($input, User $creator)
    {
        $eftkad = $this->model->newInstance([
            'membership_code' => $input->membership_code,
            'date' => Carbon::parse($input->date),
            'correspondence_address' => $input->correspondence_address,
            'mass_attendence' => $input->mass_attendence,
            'needs' => $input->needs,
            'communication_means' => $input->communication_means,
            'attend_meetings' => $input->attend_meetings,
            'need_eftkad_from_meeting' => $input->need_eftkad_from_meeting,
            'father_confession' => $input->father_confession,
            'mother_confession' => $input->mother_confession,
            'children_confession' => $input->children_confession,
            'father_confessor' => $input->father_confessor,
            'mother_confessor' => $input->mother_confessor,
            'children_confessor' => $input->children_confessor,
            'need_eftkad_by_father' => $input->need_eftkad_by_father ?? BoolType::FALSE,
            'location' => $input->location,
            'location_url' => $input->location_url,
            'general_notes' => $input->general_notes,
            'father_membership_code' => $input->father_membership_code,
            'servant_membership_code' => $input->servant_membership_code,
            'type' => $input->type,
        ]);
        $eftkad->created_by = $creator->membership_code;
        $eftkad->setRelation('creator', $creator);
        $eftkad->save();

        return $eftkad;
    }
}
