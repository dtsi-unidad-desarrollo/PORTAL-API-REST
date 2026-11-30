<?php

declare(strict_types=1);

namespace App\TeamMembers\Application\UseCases;

use App\Dependencies\Domain\Repositories\DependencyRepositoryInterface;
use App\Shared\Application\DTOs\AuthenticatedUserDTO;
use App\Shared\Domain\Exceptions\EntityNotFoundException;
use App\Shared\Domain\Exceptions\ForbiddenException;
use App\TeamMembers\Application\DTOs\TeamMemberResponseDTO;
use App\TeamMembers\Application\DTOs\UpdateTeamMemberRequestDTO;
use App\TeamMembers\Domain\Repositories\TeamMemberRepositoryInterface;

final readonly class UpdateTeamMember
{
    public function __construct(
        private DependencyRepositoryInterface $dependencyRepository,
        private TeamMemberRepositoryInterface $teamMemberRepository,
    ) {
    }

    public function execute(UpdateTeamMemberRequestDTO $request, AuthenticatedUserDTO $actor): TeamMemberResponseDTO
    {
        $dependency = $this->dependencyRepository->findBySlug($request->dependency_slug);
        if ($dependency === null) {
            throw EntityNotFoundException::forResource('Dependency', $request->dependency_slug);
        }

        if (!$actor->canManageDependency($dependency->id)) {
            throw new ForbiddenException('You do not have permission to manage team members for this dependency.');
        }

        $updated = $this->teamMemberRepository->update(
            id: $request->id,
            dependencyId: $dependency->id,
            fullName: $request->full_name,
            position: $request->position,
            updateBio: $request->update_bio,
            bio: $request->bio,
            updatePhotoUrl: $request->update_photo_url,
            photoUrl: $request->photo_url,
            isFounder: $request->is_founder,
            sortOrder: $request->sort_order,
            isActive: $request->is_active,
        );

        if ($updated === null) {
            throw EntityNotFoundException::forResource('TeamMember', $request->id);
        }

        return TeamMemberResponseDTO::fromEntity($updated);
    }
}
