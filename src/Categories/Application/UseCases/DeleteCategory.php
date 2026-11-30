<?php

declare(strict_types=1);

namespace App\Categories\Application\UseCases;

use App\Categories\Domain\Repositories\CategoryRepositoryInterface;
use App\Shared\Application\DTOs\AuthenticatedUserDTO;
use App\Shared\Domain\Exceptions\EntityNotFoundException;
use App\Shared\Domain\Exceptions\ForbiddenException;

final readonly class DeleteCategory
{
    public function __construct(
        private CategoryRepositoryInterface $categoryRepository,
    ) {
    }

    public function execute(string $slug, AuthenticatedUserDTO $actor): void
    {
        if (!$actor->isSuperAdmin()) {
            throw new ForbiddenException('Only super_admin can delete categories.');
        }

        $existing = $this->categoryRepository->findBySlug($slug);
        if ($existing === null) {
            throw EntityNotFoundException::forResource('Category', $slug);
        }

        $this->categoryRepository->delete($existing->id);
    }
}
