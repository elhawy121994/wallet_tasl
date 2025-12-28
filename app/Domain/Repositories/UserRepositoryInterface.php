<?php

namespace App\Domain\Repositories;

use App\Domain\Entities\User;

interface UserRepositoryInterface
{
    public function findByUsername(string $username): ?User;

    public function findByEmail(string $email): ?User;

    public function findByNationalId(string $nationalId): ?User;

    public function save(User $user): User;
}
