<?php

declare(strict_types=1);

namespace App\Dependencies\Interfaces\Controllers;

use App\Dependencies\Application\DTOs\DependencyResponseDTO;
use App\Dependencies\Application\UseCases\CreateDependency;
use App\Dependencies\Application\UseCases\DeleteDependency;
use App\Dependencies\Application\UseCases\GetDependencyBySlug;
use App\Dependencies\Application\UseCases\ListDependencies;
use App\Dependencies\Application\UseCases\UpdateDependency;
use App\Dependencies\Interfaces\Requests\CreateDependencyRequest;
use App\Dependencies\Interfaces\Requests\GetDependencyBySlugRequest;
use App\Dependencies\Interfaces\Requests\ListDependenciesRequest;
use App\Dependencies\Interfaces\Requests\UpdateDependencyRequest;
use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Http\Response;
use App\Shared\Interfaces\Presenters\JsonPresenter;
use App\Shared\Interfaces\Requests\RequestValidator;

final readonly class DependencyController
{
    public function __construct(
        private ListDependencies $listDependencies,
        private GetDependencyBySlug $getDependencyBySlug,
        private CreateDependency $createDependency,
        private UpdateDependency $updateDependency,
        private DeleteDependency $deleteDependency,
        private JsonPresenter $presenter,
    ) {
    }

    public function index(Request $request): Response
    {
        $requestDto = ListDependenciesRequest::fromHttpRequest($request);
        $items = $this->listDependencies->execute($requestDto);

        return $this->presenter->success(
            data: array_map(
                static fn (DependencyResponseDTO $dto): array => $dto->toArray(),
                $items,
            ),
            message: 'Dependencies retrieved successfully.',
            statusCode: 200,
            meta: [
                'resource' => 'dependencies',
                'total' => count($items),
            ],
        );
    }

    public function showBySlug(Request $request): Response
    {
        $requestDto = GetDependencyBySlugRequest::fromHttpRequest($request);
        $dependencyDto = $this->getDependencyBySlug->execute($requestDto);

        return $this->presenter->success(
            data: $dependencyDto->toArray(),
            message: 'Dependency retrieved successfully.',
            statusCode: 200,
            meta: [
                'resource' => 'dependencies',
                'slug' => $dependencyDto->slug,
            ],
        );
    }

    public function store(Request $request): Response
    {
        $actor = RequestValidator::requireAuthUser($request);
        $requestDto = CreateDependencyRequest::fromHttpRequest($request);
        $dependencyDto = $this->createDependency->execute($requestDto, $actor);

        return $this->presenter->success(
            data: $dependencyDto->toArray(),
            message: 'Dependency created successfully.',
            statusCode: 201,
            meta: [
                'resource' => 'dependencies',
                'slug' => $dependencyDto->slug,
            ],
        );
    }

    public function update(Request $request): Response
    {
        $actor = RequestValidator::requireAuthUser($request);
        $requestDto = UpdateDependencyRequest::fromHttpRequest($request);
        $dependencyDto = $this->updateDependency->execute($requestDto, $actor);

        return $this->presenter->success(
            data: $dependencyDto->toArray(),
            message: 'Dependency updated successfully.',
            statusCode: 200,
            meta: [
                'resource' => 'dependencies',
                'slug' => $dependencyDto->slug,
            ],
        );
    }

    public function destroy(Request $request): Response
    {
        $actor = RequestValidator::requireAuthUser($request);
        $slug = RequestValidator::requireValidSlug($request, 'slug', 'slug', 100);
        $this->deleteDependency->execute($slug, $actor);

        return $this->presenter->success(
            data: ['slug' => $slug, 'deleted' => true],
            message: 'Dependency deleted successfully.',
            statusCode: 200,
            meta: ['resource' => 'dependencies'],
        );
    }
}
