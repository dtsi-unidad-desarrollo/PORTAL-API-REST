<?php

declare(strict_types=1);

namespace App\Categories\Application\UseCases;

use App\Categories\Application\DTOs\CategoryResponseDTO;
use App\Categories\Application\DTOs\UpdateCategoryRequestDTO;
use App\Categories\Domain\Repositories\CategoryRepositoryInterface;
use App\Shared\Application\DTOs\AuthenticatedUserDTO;
use App\Shared\Domain\Exceptions\ConflictException;
use App\Shared\Domain\Exceptions\EntityNotFoundException;
use App\Shared\Domain\Exceptions\ForbiddenException;

final readonly class UpdateCategory
{
    public function __construct(
        private CategoryRepositoryInterface $categoryRepository,
    ) {
    }

    public function execute(UpdateCategoryRequestDTO $request, AuthenticatedUserDTO $actor): CategoryResponseDTO
    {
        if (!$actor->isSuperAdmin()) {
            throw new ForbiddenException('Only super_admin can update categories.');
        }

        $existing = $this->categoryRepository->findBySlug($request->target_slug);
        if ($existing === null) {
            throw EntityNotFoundException::forResource('Category', $request->target_slug);
        }

        if ($request->slug !== null && $request->slug !== $existing->slug) {
            $duplicate = $this->categoryRepository->findBySlug($request->slug);
            if ($duplicate !== null && $duplicate->id !== $existing->id) {
                throw new ConflictException(sprintf('Category slug "%s" already exists.', $request->slug));
            }
        }

        $updated = $this->categoryRepository->update($existing->id, $request->name, $request->slug);
        if ($updated === null) {
            throw EntityNotFoundException::forResource('Category', $request->target_slug);
        }

        return CategoryResponseDTO::fromEntity($updated);
    }
}
