<?php

declare(strict_types=1);

namespace App\Dependencies\Application\UseCases;

use App\Dependencies\Application\DTOs\CreateDependencyRequestDTO;
use App\Dependencies\Application\DTOs\DependencyResponseDTO;
use App\Dependencies\Domain\Repositories\DependencyRepositoryInterface;
use App\Shared\Application\DTOs\AuthenticatedUserDTO;
use App\Shared\Domain\Exceptions\ConflictException;
use App\Shared\Domain\Exceptions\ForbiddenException;

final readonly class CreateDependency
{
    public function __construct(
        private DependencyRepositoryInterface $dependencyRepository,
    ) {
    }

    public function execute(CreateDependencyRequestDTO $request, AuthenticatedUserDTO $actor): DependencyResponseDTO
    {
        if (!$actor->isSuperAdmin()) {
            throw new ForbiddenException('Only super_admin can create dependencies.');
        }

        if ($this->dependencyRepository->findBySlug($request->slug) !== null) {
            throw new ConflictException(sprintf('Dependency slug "%s" already exists.', $request->slug));
        }

        $created = $this->dependencyRepository->create(
            slug: $request->slug,
            name: $request->name,
            acronym: $request->acronym,
            description: $request->description,
            isMain: $request->is_main,
            isActive: $request->is_active,
            theme: $request->theme,
            contactInfo: $request->contact_info,
        );

        return DependencyResponseDTO::fromEntity($created);
    }
}
