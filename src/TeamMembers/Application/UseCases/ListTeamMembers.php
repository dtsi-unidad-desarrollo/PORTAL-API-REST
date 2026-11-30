<?php

declare(strict_types=1);

namespace App\TeamMembers\Application\UseCases;

use App\Dependencies\Domain\Repositories\DependencyRepositoryInterface;
use App\Shared\Domain\Exceptions\EntityNotFoundException;
use App\TeamMembers\Application\DTOs\ListTeamMembersRequestDTO;
use App\TeamMembers\Application\DTOs\TeamMemberResponseDTO;
use App\TeamMembers\Domain\Entities\TeamMember;
use App\TeamMembers\Domain\Repositories\TeamMemberRepositoryInterface;

final readonly class ListTeamMembers
{
    public function __construct(
        private DependencyRepositoryInterface $dependencyRepository,
        private TeamMemberRepositoryInterface $teamMemberRepository,
    ) {
    }

    /**
     * @return list<TeamMemberResponseDTO>
     */
    public function execute(ListTeamMembersRequestDTO $request): array
    {
        $dependency = $this->dependencyRepository->findActiveBySlug($request->dependency_slug);
        if ($dependency === null) {
            throw EntityNotFoundException::forResource('Dependency', $request->dependency_slug);
        }

        $members = $this->teamMemberRepository->findActiveByDependencyId(
            dependencyId: $dependency->id,
            isFounder: $request->is_founder,
        );

        return array_map(
            static fn (TeamMember $member): TeamMemberResponseDTO => TeamMemberResponseDTO::fromEntity($member),
            $members,
        );
    }
}
