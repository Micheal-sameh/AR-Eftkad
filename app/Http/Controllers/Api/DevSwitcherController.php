<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\BaseController;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Local-development "sign in as any user" switcher (the DEV pill in the navbar).
 *
 * Gated twice: routes/api.php only registers these routes when config('app.dev_switcher') is on,
 * and every action here re-checks the environment at request time (403 otherwise), so neither
 * the user list nor the password-less sign-in can be reached outside local development.
 */
class DevSwitcherController extends BaseController
{
    private function ensureEnabled(): void
    {
        abort_unless(app()->isLocal() && config('app.dev_switcher') === true, 403);
    }

    /** Everyone who can sign in: admins/owner first (they're the personas most often needed), then by name. */
    public function users()
    {
        $this->ensureEnabled();

        $users = User::query()->with('roles')->get(['id', 'name', 'email', 'membership_code'])
            ->map(function (User $u) {
                $role = $u->roles->first()?->name ?? UserRole::USER;

                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'email' => $u->email,
                    'membership_code' => $u->membership_code,
                    'role' => $role,
                    'role_label' => UserRole::getStringValue($role),
                    'rank' => UserRole::rank($role),
                ];
            })
            ->sortBy([['rank', 'desc'], ['name', 'asc']])
            ->values();

        return $this->apiResponse($users);
    }

    /** Issues a token for the chosen user (no password: that's the point of the dev tool). */
    public function switch(Request $request)
    {
        $this->ensureEnabled();

        $data = $request->validate(['user_id' => 'required|integer']);
        $user = User::with('roles')->findOrFail($data['user_id']);

        return $this->apiResponse([
            'token' => $user->createToken('dev-switcher')->plainTextToken,
            'user' => new UserResource($user),
        ]);
    }
}
