<?php

declare(strict_types=1);

namespace App\TeamMembers\Domain\Repositories;

use App\TeamMembers\Domain\Entities\TeamMember;

interface TeamMemberRepositoryInterface
{
    /**
     * @return list<TeamMember>
     */
    public function findActiveByDependencyId(string $dependencyId, ?bool $isFounder = null): array;

    public function findByIdAndDependencyId(string $id, string $dependencyId): ?TeamMember;

    public function create(
        string $dependencyId,
        string $fullName,
        string $position,
        ?string $bio,
        ?string $photoUrl,
        bool $isFounder,
        int $sortOrder,
        bool $isActive,
    ): TeamMember;

    public function update(
        string $id,
        string $dependencyId,
        ?string $fullName,
        ?string $position,
        bool $updateBio,
        ?string $bio,
        bool $updatePhotoUrl,
        ?string $photoUrl,
        ?bool $isFounder,
        ?int $sortOrder,
        ?bool $isActive,
    ): ?TeamMember;

    public function delete(string $id, string $dependencyId): bool;
}
