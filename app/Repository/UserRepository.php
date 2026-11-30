<?php

namespace App\Repository;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Str;

class UserRepository
{
    public function __construct(protected User $model) {}

    public int $perPage = 10;

    /**
     * One page of users, optionally narrowed by a name/membership-code search (q), a role, a type
     * (1, 2, or "none" for not set yet) and a status ("active": has signed in with SSO;
     * "invited": added by an admin and not signed in yet).
     */
    public function index(array $filters = [])
    {
        $search = trim((string) ($filters['q'] ?? ''));
        $role = $filters['role'] ?? null;
        $type = $filters['type'] ?? null;
        $status = $filters['status'] ?? null;

        // UserResource reads ->roles for every row; eager-load to avoid one query per user.
        return $this->model->query()->with('roles')
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.addcslashes($search, '\%_').'%';
                $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('membership_code', 'like', $like));
            })
            ->when($role, fn ($query) => $query->role($role))
            ->when($type === 'none', fn ($query) => $query->whereNull('type'))
            ->when($type !== null && $type !== 'none', fn ($query) => $query->where('type', (int) $type))
            ->when($status === 'active', fn ($query) => $query->whereNotNull('avarewase_sub'))
            ->when($status === 'invited', fn ($query) => $query->whereNull('avarewase_sub'))
            ->orderBy('name')
            ->paginate($this->perPage)
            ->withQueryString();
    }

    public function find($id)
    {
        return $this->model->with('roles')->find($id);
    }

    public function show($id)
    {
        return $this->find($id);
    }

    /**
     * A user added by an admin, not yet linked to SSO (avarewase_sub stays null). The password is
     * random and never used: sign-in is through SSO, which links the account by membership code.
     */
    public function create(array $data): User
    {
        $user = $this->model->create([
            'name' => $data['name'],
            'membership_code' => $data['membership_code'],
            'type' => $data['type'],
            'phone' => $data['phone'] ?? null,
            'password' => bcrypt(Str::random(40)),
        ]);
        $user->assignRole(UserRole::USER);

        return $user->load('roles');
    }

    /** Soft delete, and sign the user out everywhere. */
    public function delete(User $user): void
    {
        $user->tokens()->delete();
        $user->delete();
    }

    public function updateType(User $user, int $type): User
    {
        $user->update(['type' => $type]);

        return $user;
    }

    public function updateRole(User $user, string $role): User
    {
        $user->syncRoles([$role]);

        return $user;
    }
}
