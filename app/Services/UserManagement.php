<?php

namespace App\Services;

use App\Models\User;

class UserManagement extends users
{
    public function create(array $data): User
    {
        return $this->createForAdministration($data);
    }

    public function update(int $id, array $data): User
    {
        $user = $this->userRepository->findById($id);

        return $this->updateForAdministration($user, $data);
    }
}
