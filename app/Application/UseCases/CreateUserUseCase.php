<?php

namespace App\Application\UseCases;

use App\Application\DTOs\UserDTO;
use App\Domain\Entities\User;
use App\Domain\Repositories\UserRepositoryInterface;
use Illuminate\Support\Facades\Hash;

final class CreateUserUseCase
{
    public function __construct(
        private UserRepositoryInterface $userRepository
    ) {
    }

    public function execute(
        string $name,
        string $email,
        string $username,
        string $password,
        ?string $nationalId = null
    ): UserDTO {
        // Check if username already exists
        $existingUser = $this->userRepository->findByUsername($username);
        if ($existingUser) {
            throw new \DomainException('Username already exists');
        }

        // Check if email already exists
        $existingEmail = $this->userRepository->findByEmail($email);
        if ($existingEmail) {
            throw new \DomainException('Email already exists');
        }

        // Check if national_id already exists (if provided)
        if ($nationalId) {
            $existingNationalId = $this->userRepository->findByNationalId($nationalId);
            if ($existingNationalId) {
                throw new \DomainException('National ID already exists');
            }
        }

        // Hash password
        $hashedPassword = Hash::make($password);

        // Create user entity
        $user = new User(
            id: null,
            name: $name,
            email: $email,
            username: $username,
            hashedPassword: $hashedPassword,
            nationalId: $nationalId
        );

        // Save user
        $savedUser = $this->userRepository->save($user);

        // Return DTO
        return new UserDTO(
            id: $savedUser->id,
            name: $savedUser->name,
            email: $savedUser->email,
            username: $savedUser->username,
            nationalId: $savedUser->nationalId,
            createdAt: now()->toDateTimeString()
        );
    }
}

