<?php

namespace App\Application\DTOs;

final class UserDTO
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public string $username,
        public ?string $nationalId,
        public string $createdAt
    ) {
    }
}

