<?php

declare(strict_types=1);

namespace App\Downloads\Interfaces\Controllers;

use App\Downloads\Application\DTOs\DownloadResponseDTO;
use App\Downloads\Application\UseCases\CreateDownload;
use App\Downloads\Application\UseCases\DeleteDownload;
use App\Downloads\Application\UseCases\ListDownloads;
use App\Downloads\Application\UseCases\UpdateDownload;
use App\Downloads\Interfaces\Requests\CreateDownloadRequest;
use App\Downloads\Interfaces\Requests\ListDownloadsRequest;
use App\Downloads\Interfaces\Requests\UpdateDownloadRequest;
use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Http\Response;
use App\Shared\Interfaces\Presenters\JsonPresenter;
use App\Shared\Interfaces\Requests\RequestValidator;

final readonly class DownloadController
{
    public function __construct(
        private ListDownloads $listDownloads,
        private CreateDownload $createDownload,
        private UpdateDownload $updateDownload,
        private DeleteDownload $deleteDownload,
        private JsonPresenter $presenter,
    ) {
    }

    public function listByDependency(Request $request): Response
    {
        $requestDto = ListDownloadsRequest::fromHttpRequest($request);
        $items = $this->listDownloads->execute($requestDto);

        return $this->presenter->success(
            data: array_map(
                static fn (DownloadResponseDTO $dto): array => $dto->toArray(),
                $items,
            ),
            message: 'Downloads retrieved successfully.',
            statusCode: 200,
            meta: [
                'resource' => 'downloads',
                'dependency_slug' => $requestDto->dependency_slug,
                'total' => count($items),
            ],
        );
    }

    public function store(Request $request): Response
    {
        $actor = RequestValidator::requireAuthUser($request);
        $requestDto = CreateDownloadRequest::fromHttpRequest($request);
        $downloadDto = $this->createDownload->execute($requestDto, $actor);

        return $this->presenter->success(
            data: $downloadDto->toArray(),
            message: 'Download created successfully.',
            statusCode: 201,
            meta: [
                'resource' => 'downloads',
                'dependency_slug' => $requestDto->dependency_slug,
            ],
        );
    }

    public function update(Request $request): Response
    {
        $actor = RequestValidator::requireAuthUser($request);
        $requestDto = UpdateDownloadRequest::fromHttpRequest($request);
        $downloadDto = $this->updateDownload->execute($requestDto, $actor);

        return $this->presenter->success(
            data: $downloadDto->toArray(),
            message: 'Download updated successfully.',
            statusCode: 200,
            meta: [
                'resource' => 'downloads',
                'dependency_slug' => $requestDto->dependency_slug,
            ],
        );
    }

    public function destroy(Request $request): Response
    {
        $actor = RequestValidator::requireAuthUser($request);
        $dependencySlug = RequestValidator::requireValidSlug($request, 'slug', 'slug', 100);
        $id = RequestValidator::requireUuidParam($request, 'id', 'id');

        $this->deleteDownload->execute($dependencySlug, $id, $actor);

        return $this->presenter->success(
            data: ['id' => $id, 'deleted' => true],
            message: 'Download deleted successfully.',
            statusCode: 200,
            meta: [
                'resource' => 'downloads',
                'dependency_slug' => $dependencySlug,
            ],
        );
    }
}
