<?php

declare(strict_types=1);

namespace App\Categories\Application\UseCases;

use App\Categories\Application\DTOs\CategoryResponseDTO;
use App\Categories\Application\DTOs\CreateCategoryRequestDTO;
use App\Categories\Domain\Repositories\CategoryRepositoryInterface;
use App\Shared\Application\DTOs\AuthenticatedUserDTO;
use App\Shared\Domain\Exceptions\ConflictException;
use App\Shared\Domain\Exceptions\ForbiddenException;

final readonly class CreateCategory
{
    public function __construct(
        private CategoryRepositoryInterface $categoryRepository,
    ) {
    }

    public function execute(CreateCategoryRequestDTO $request, AuthenticatedUserDTO $actor): CategoryResponseDTO
    {
        if (!$actor->isSuperAdmin()) {
            throw new ForbiddenException('Only super_admin can create categories.');
        }

        if ($this->categoryRepository->findBySlug($request->slug) !== null) {
            throw new ConflictException(sprintf('Category slug "%s" already exists.', $request->slug));
        }

        $created = $this->categoryRepository->create($request->name, $request->slug);

        return CategoryResponseDTO::fromEntity($created);
    }
}
