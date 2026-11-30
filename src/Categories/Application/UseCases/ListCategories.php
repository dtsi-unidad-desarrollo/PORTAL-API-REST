<?php

declare(strict_types=1);

namespace App\Categories\Application\UseCases;

use App\Categories\Application\DTOs\CategoryResponseDTO;
use App\Categories\Domain\Entities\Category;
use App\Categories\Domain\Repositories\CategoryRepositoryInterface;

final readonly class ListCategories
{
    public function __construct(
        private CategoryRepositoryInterface $categoryRepository,
    ) {
    }

    /**
     * @return list<CategoryResponseDTO>
     */
    public function execute(): array
    {
        $categories = $this->categoryRepository->findAll();

        return array_map(
            static fn (Category $category): CategoryResponseDTO => CategoryResponseDTO::fromEntity($category),
            $categories,
        );
    }
}
