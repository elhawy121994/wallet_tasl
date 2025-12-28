<?php

namespace App\Infrastructure\Repositories;

use App\Domain\Entities\User;
use App\Domain\Repositories\UserRepositoryInterface;
use App\Models\User as UserModel;

final class EloquentUserRepository implements UserRepositoryInterface
{
    public function findByUsername(string $username): ?User
    {
        $model = UserModel::where('username', $username)->first();

        if (!$model) {
            return null;
        }

        return $this->toEntity($model);
    }

    public function findByEmail(string $email): ?User
    {
        $model = UserModel::where('email', $email)->first();

        if (!$model) {
            return null;
        }

        return $this->toEntity($model);
    }

    public function findByNationalId(string $nationalId): ?User
    {
        $model = UserModel::where('national_id', $nationalId)->first();

        if (!$model) {
            return null;
        }

        return $this->toEntity($model);
    }

    public function save(User $user): User
    {
        $model = $user->id
            ? UserModel::findOrFail($user->id)
            : new UserModel();

        $model->name = $user->name;
        $model->email = $user->email;
        $model->username = $user->username;
        $model->password = $user->hashedPassword;
        $model->national_id = $user->nationalId;
        $model->save();

        return $this->toEntity($model);
    }

    private function toEntity(UserModel $model): User
    {
        return new User(
            id: $model->id,
            name: $model->name,
            email: $model->email,
            username: $model->username,
            hashedPassword: $model->password,
            nationalId: $model->national_id
        );
    }
}

