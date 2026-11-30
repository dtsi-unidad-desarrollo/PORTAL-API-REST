<?php

declare(strict_types=1);

namespace App\TeamMembers\Application\UseCases;

use App\Dependencies\Domain\Repositories\DependencyRepositoryInterface;
use App\Shared\Application\DTOs\AuthenticatedUserDTO;
use App\Shared\Domain\Exceptions\EntityNotFoundException;
use App\Shared\Domain\Exceptions\ForbiddenException;
use App\TeamMembers\Domain\Repositories\TeamMemberRepositoryInterface;

final readonly class DeleteTeamMember
{
    public function __construct(
        private DependencyRepositoryInterface $dependencyRepository,
        private TeamMemberRepositoryInterface $teamMemberRepository,
    ) {
    }

    public function execute(string $dependencySlug, string $id, AuthenticatedUserDTO $actor): void
    {
        $dependency = $this->dependencyRepository->findBySlug($dependencySlug);
        if ($dependency === null) {
            throw EntityNotFoundException::forResource('Dependency', $dependencySlug);
        }

        if (!$actor->canManageDependency($dependency->id)) {
            throw new ForbiddenException('You do not have permission to manage team members for this dependency.');
        }

        $deleted = $this->teamMemberRepository->delete($id, $dependency->id);
        if (!$deleted) {
            throw EntityNotFoundException::forResource('TeamMember', $id);
        }
    }
}
