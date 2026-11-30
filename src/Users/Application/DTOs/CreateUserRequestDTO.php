<?php

declare(strict_types=1);

namespace App\Users\Application\DTOs;

final readonly class CreateUserRequestDTO
{
    public function __construct(
        public ?string $dependency_id,
        public string $full_name,
        public string $email,
        public string $password,
        public string $role,
        public bool $is_active,
    ) {
    }
}
