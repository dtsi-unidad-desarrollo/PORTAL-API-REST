<?php

declare(strict_types=1);

namespace App\Dependencies\Application\UseCases;

use App\Dependencies\Domain\Repositories\DependencyRepositoryInterface;
use App\Shared\Application\DTOs\AuthenticatedUserDTO;
use App\Shared\Domain\Exceptions\EntityNotFoundException;
use App\Shared\Domain\Exceptions\ForbiddenException;

final readonly class DeleteDependency
{
    public function __construct(
        private DependencyRepositoryInterface $dependencyRepository,
    ) {
    }

    public function execute(string $slug, AuthenticatedUserDTO $actor): void
    {
        if (!$actor->isSuperAdmin()) {
            throw new ForbiddenException('Only super_admin can delete dependencies.');
        }

        $existing = $this->dependencyRepository->findBySlug($slug);
        if ($existing === null) {
            throw EntityNotFoundException::forResource('Dependency', $slug);
        }

        if ($existing->isMain) {
            throw new ForbiddenException('The main institutional portal dependency cannot be deleted.');
        }

        $this->dependencyRepository->delete($existing->id);
    }
}
