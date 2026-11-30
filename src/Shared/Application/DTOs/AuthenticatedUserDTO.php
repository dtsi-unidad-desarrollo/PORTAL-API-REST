<?php

declare(strict_types=1);

namespace App\Shared\Application\DTOs;

final readonly class AuthenticatedUserDTO
{
    public function __construct(
        public string $user_id,
        public ?string $dependency_id,
        public string $full_name,
        public string $email,
        public string $role,
        public int $issued_at,
        public int $expires_at,
        public string $token_id,
    ) {
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function canManageDependency(?string $targetDependencyId): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if ($targetDependencyId === null) {
            return $this->dependency_id === null && in_array($this->role, ['dependency_admin', 'editor'], true);
        }

        return $this->dependency_id === $targetDependencyId
            && in_array($this->role, ['dependency_admin', 'editor'], true);
    }
}
