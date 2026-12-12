<?php

namespace App\Repositories;

use App\Contracts\UserInterface;
use App\Models\User;

class UserRepository extends BaseRepository implements UserInterface
{
    public function __construct()
    {
        // Initialize BaseRepository with the User model.
        parent::__construct('User');
    }

    /**
     * Find a user by email.
     */
    public function getByEmail(string $email): ?User
    {
        return $this->model->newQuery()
            ->where('email', $email)
            ->first();
    }

    /**
     * Create a new user.
     */
    public function create(array $data): User
    {
        /** @var User $user */
        $user = $this->model->newQuery()->create($data);

        return $user;
    }

    /**
     * Get all role IDs assigned to a user.
     */
    public function getRoleIds(User $user): array
    {
        return $user->roles()
            ->pluck('id')
            ->toArray();
    }
}
