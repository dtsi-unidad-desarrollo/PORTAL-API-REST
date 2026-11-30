<?php

declare(strict_types=1);

namespace App\Auth\Application\DTOs;

final readonly class LoginRequestDTO
{
    public function __construct(
        public string $email,
        public string $password,
    ) {
    }
}
