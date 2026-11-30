<?php

declare(strict_types=1);

namespace App\Categories\Interfaces\Controllers;

use App\Categories\Application\DTOs\CategoryResponseDTO;
use App\Categories\Application\UseCases\CreateCategory;
use App\Categories\Application\UseCases\DeleteCategory;
use App\Categories\Application\UseCases\ListCategories;
use App\Categories\Application\UseCases\UpdateCategory;
use App\Categories\Interfaces\Requests\CreateCategoryRequest;
use App\Categories\Interfaces\Requests\UpdateCategoryRequest;
use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Http\Response;
use App\Shared\Interfaces\Presenters\JsonPresenter;
use App\Shared\Interfaces\Requests\RequestValidator;

final readonly class CategoryController
{
    public function __construct(
        private ListCategories $listCategories,
        private CreateCategory $createCategory,
        private UpdateCategory $updateCategory,
        private DeleteCategory $deleteCategory,
        private JsonPresenter $presenter,
    ) {
    }

    public function index(Request $request): Response
    {
        $items = $this->listCategories->execute();

        return $this->presenter->success(
            data: array_map(
                static fn (CategoryResponseDTO $dto): array => $dto->toArray(),
                $items,
            ),
            message: 'Categories retrieved successfully.',
            statusCode: 200,
            meta: [
                'resource' => 'categories',
                'total' => count($items),
            ],
        );
    }

    public function store(Request $request): Response
    {
        $actor = RequestValidator::requireAuthUser($request);
        $requestDto = CreateCategoryRequest::fromHttpRequest($request);
        $categoryDto = $this->createCategory->execute($requestDto, $actor);

        return $this->presenter->success(
            data: $categoryDto->toArray(),
            message: 'Category created successfully.',
            statusCode: 201,
            meta: ['resource' => 'categories'],
        );
    }

    public function update(Request $request): Response
    {
        $actor = RequestValidator::requireAuthUser($request);
        $requestDto = UpdateCategoryRequest::fromHttpRequest($request);
        $categoryDto = $this->updateCategory->execute($requestDto, $actor);

        return $this->presenter->success(
            data: $categoryDto->toArray(),
            message: 'Category updated successfully.',
            statusCode: 200,
            meta: ['resource' => 'categories'],
        );
    }

    public function destroy(Request $request): Response
    {
        $actor = RequestValidator::requireAuthUser($request);
        $slug = RequestValidator::requireValidSlug($request, 'slug', 'slug', 120);
        $this->deleteCategory->execute($slug, $actor);

        return $this->presenter->success(
            data: ['slug' => $slug, 'deleted' => true],
            message: 'Category deleted successfully.',
            statusCode: 200,
            meta: ['resource' => 'categories'],
        );
    }
}
