<?php

declare(strict_types=1);

namespace App\Users\Application\DTOs;

use App\Users\Domain\Entities\User;
use DateTimeInterface;

final readonly class UserResponseDTO
{
    public function __construct(
        public string $id,
        public ?string $dependency_id,
        public string $full_name,
        public string $email,
        public string $role,
        public bool $is_active,
        public ?string $last_login_at,
        public string $created_at,
        public string $updated_at,
    ) {
    }

    public static function fromEntity(User $user): self
    {
        return new self(
            id: $user->id,
            dependency_id: $user->dependencyId,
            full_name: $user->fullName,
            email: $user->email,
            role: $user->role,
            is_active: $user->isActive,
            last_login_at: $user->lastLoginAt?->format(DateTimeInterface::ATOM),
            created_at: $user->createdAt->format(DateTimeInterface::ATOM),
            updated_at: $user->updatedAt->format(DateTimeInterface::ATOM),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'dependency_id' => $this->dependency_id,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'role' => $this->role,
            'is_active' => $this->is_active,
            'last_login_at' => $this->last_login_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
