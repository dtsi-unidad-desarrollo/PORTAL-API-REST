<?php

declare(strict_types=1);

namespace App\Dependencies\Domain\Repositories;

use App\Dependencies\Domain\Entities\Dependency;

interface DependencyRepositoryInterface
{
    public function findById(string $id): ?Dependency;

    public function findActiveBySlug(string $slug): ?Dependency;

    public function findBySlug(string $slug): ?Dependency;

    /**
     * @return list<Dependency>
     */
    public function findAllActive(?bool $isMain = null): array;

    /**
     * @param array<string, mixed> $theme
     * @param array<string, mixed> $contactInfo
     */
    public function create(
        string $slug,
        string $name,
        ?string $acronym,
        ?string $description,
        bool $isMain,
        bool $isActive,
        array $theme,
        array $contactInfo,
    ): Dependency;

    /**
     * @param array<string, mixed>|null $theme
     * @param array<string, mixed>|null $contactInfo
     */
    public function update(
        string $id,
        ?string $slug,
        ?string $name,
        bool $updateAcronym,
        ?string $acronym,
        bool $updateDescription,
        ?string $description,
        ?bool $isMain,
        ?bool $isActive,
        ?array $theme,
        ?array $contactInfo,
    ): ?Dependency;

    public function delete(string $id): bool;
}
