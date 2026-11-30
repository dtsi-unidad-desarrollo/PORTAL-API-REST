<?php

declare(strict_types=1);

namespace App\Sections\Interfaces\Controllers;

use App\Sections\Application\DTOs\SectionResponseDTO;
use App\Sections\Application\UseCases\CreateSection;
use App\Sections\Application\UseCases\DeleteSection;
use App\Sections\Application\UseCases\GetDependencySections;
use App\Sections\Application\UseCases\UpdateSection;
use App\Sections\Interfaces\Requests\CreateSectionRequest;
use App\Sections\Interfaces\Requests\GetDependencySectionsRequest;
use App\Sections\Interfaces\Requests\UpdateSectionRequest;
use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Http\Response;
use App\Shared\Interfaces\Presenters\JsonPresenter;
use App\Shared\Interfaces\Requests\RequestValidator;

final readonly class SectionController
{
    public function __construct(
        private GetDependencySections $getDependencySections,
        private CreateSection $createSection,
        private UpdateSection $updateSection,
        private DeleteSection $deleteSection,
        private JsonPresenter $presenter,
    ) {
    }

    public function listByDependency(Request $request): Response
    {
        $requestDto = GetDependencySectionsRequest::fromHttpRequest($request);
        $items = $this->getDependencySections->execute($requestDto);

        return $this->presenter->success(
            data: array_map(
                static fn (SectionResponseDTO $dto): array => $dto->toArray(),
                $items,
            ),
            message: 'Dependency sections retrieved successfully.',
            statusCode: 200,
            meta: [
                'resource' => 'sections',
                'dependency_slug' => $requestDto->dependency_slug,
                'total' => count($items),
            ],
        );
    }

    public function store(Request $request): Response
    {
        $actor = RequestValidator::requireAuthUser($request);
        $requestDto = CreateSectionRequest::fromHttpRequest($request);
        $sectionDto = $this->createSection->execute($requestDto, $actor);

        return $this->presenter->success(
            data: $sectionDto->toArray(),
            message: 'Section created successfully.',
            statusCode: 201,
            meta: [
                'resource' => 'sections',
                'dependency_slug' => $requestDto->dependency_slug,
            ],
        );
    }

    public function update(Request $request): Response
    {
        $actor = RequestValidator::requireAuthUser($request);
        $requestDto = UpdateSectionRequest::fromHttpRequest($request);
        $sectionDto = $this->updateSection->execute($requestDto, $actor);

        return $this->presenter->success(
            data: $sectionDto->toArray(),
            message: 'Section updated successfully.',
            statusCode: 200,
            meta: [
                'resource' => 'sections',
                'dependency_slug' => $requestDto->dependency_slug,
            ],
        );
    }

    public function destroy(Request $request): Response
    {
        $actor = RequestValidator::requireAuthUser($request);
        $dependencySlug = RequestValidator::requireValidSlug($request, 'slug', 'slug', 100);
        $sectionSlug = RequestValidator::requireValidSlug($request, 'section_slug', 'section_slug', 100);

        $this->deleteSection->execute($dependencySlug, $sectionSlug, $actor);

        return $this->presenter->success(
            data: ['slug' => $sectionSlug, 'deleted' => true],
            message: 'Section deleted successfully.',
            statusCode: 200,
            meta: [
                'resource' => 'sections',
                'dependency_slug' => $dependencySlug,
            ],
        );
    }
}
