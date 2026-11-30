<?php

declare(strict_types=1);

namespace App\Users\Domain\Repositories;

use App\Users\Domain\Entities\User;

interface UserRepositoryInterface
{
    /**
     * @return list<User>
     */
    public function findAll(): array;

    public function findById(string $id): ?User;

    public function findByEmail(string $email): ?User;

    public function create(
        string $fullName,
        string $email,
        string $passwordHash,
        string $role,
        ?string $dependencyId,
        bool $isActive,
    ): User;

    public function update(
        string $id,
        ?string $fullName,
        ?string $email,
        ?string $passwordHash,
        ?string $role,
        bool $updateDependencyId,
        ?string $dependencyId,
        ?bool $isActive,
    ): ?User;

    public function delete(string $id): bool;

    public function updateLastLoginAt(string $id): void;

    public function updatePasswordHash(string $id, string $passwordHash): void;
}
