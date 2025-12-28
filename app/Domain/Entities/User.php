<?php

namespace App\Domain\Entities;

final class User
{
    public function __construct(
        public ?int $id,
        public string $name,
        public string $email,
        public string $username,
        public string $hashedPassword,
        public ?string $nationalId = null
    ) {
    }
}

