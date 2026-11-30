<?php

declare(strict_types=1);

namespace App\Users\Domain\Entities;

use App\Shared\Domain\Exceptions\DomainValidationException;
use DateTimeImmutable;

final readonly class User
{
    public const array VALID_ROLES = [
        'super_admin',
        'dependency_admin',
        'editor',
    ];

    public function __construct(
        public string $id,
        public ?string $dependencyId,
        public string $fullName,
        public string $email,
        public string $passwordHash,
        public string $role,
        public bool $isActive,
        public ?DateTimeImmutable $lastLoginAt,
        public DateTimeImmutable $createdAt,
        public DateTimeImmutable $updatedAt,
    ) {
        if (trim($this->id) === '' || trim($this->fullName) === '' || trim($this->email) === '' || trim($this->passwordHash) === '') {
            throw new DomainValidationException('User entity requires non-empty id, full_name, email, and password_hash.');
        }

        if (!in_array($this->role, self::VALID_ROLES, true)) {
            throw new DomainValidationException('Invalid user role.');
        }

        if ($this->role === 'dependency_admin' && $this->dependencyId === null) {
            throw new DomainValidationException(
                'Validation failed.',
                ['dependency_id' => 'dependency_admin users must be assigned to a dependency_id.'],
            );
        }
    }
}
