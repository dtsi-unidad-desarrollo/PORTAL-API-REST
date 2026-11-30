<?php

declare(strict_types=1);

namespace App\Users\Application\DTOs;

final readonly class UpdateUserRequestDTO
{
    public function __construct(
        public string $id,
        public ?string $full_name = null,
        public ?string $email = null,
        public ?string $password = null,
        public ?string $role = null,
        public bool $update_dependency_id = false,
        public ?string $dependency_id = null,
        public ?bool $is_active = null,
    ) {
    }
}
