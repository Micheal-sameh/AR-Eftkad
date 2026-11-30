<?php

namespace App\Services;

use App\Models\User;
use App\Repository\UserRepository;

class UserService
{
    public function __construct(protected UserRepository $userRepository) {}

    /** @param  array{q?: ?string, role?: ?string, type?: ?string, status?: ?string}  $filters */
    public function index(array $filters = [])
    {
        $users = $this->userRepository->index($filters);

        return [
            'users' => $users,
            'users_count' => $users->total(),
        ];
    }

    public function show($id)
    {
        return $this->userRepository->show($id);
    }

    public function create(array $data)
    {
        return $this->userRepository->create($data);
    }

    public function delete(User $user): void
    {
        $this->userRepository->delete($user);
    }

    public function updateType($id, int $type)
    {
        $user = $this->userRepository->find($id);

        if (! $user) {
            return null;
        }

        return $this->userRepository->updateType($user, $type);
    }

    public function updateRole($id, string $role)
    {
        $user = $this->userRepository->find($id);

        if (! $user) {
            return null;
        }

        return $this->userRepository->updateRole($user, $role);
    }
}
