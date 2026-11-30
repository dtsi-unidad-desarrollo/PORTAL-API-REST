<?php

declare(strict_types=1);

namespace App\News\Interfaces\Controllers;

use App\News\Application\DTOs\NewsResponseDTO;
use App\News\Application\UseCases\CreateNews;
use App\News\Application\UseCases\DeleteNews;
use App\News\Application\UseCases\GetNewsBySlug;
use App\News\Application\UseCases\ListNews;
use App\News\Application\UseCases\UpdateNews;
use App\News\Interfaces\Requests\CreateNewsRequest;
use App\News\Interfaces\Requests\GetNewsBySlugRequest;
use App\News\Interfaces\Requests\ListNewsRequest;
use App\News\Interfaces\Requests\UpdateNewsRequest;
use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Http\Response;
use App\Shared\Interfaces\Presenters\JsonPresenter;
use App\Shared\Interfaces\Requests\RequestValidator;

final readonly class NewsController
{
    public function __construct(
        private ListNews $listNews,
        private GetNewsBySlug $getNewsBySlug,
        private CreateNews $createNews,
        private UpdateNews $updateNews,
        private DeleteNews $deleteNews,
        private JsonPresenter $presenter,
    ) {
    }

    public function index(Request $request): Response
    {
        $requestDto = ListNewsRequest::fromHttpRequest($request);
        $result = $this->listNews->execute($requestDto);

        return $this->presenter->success(
            data: array_map(
                static fn (NewsResponseDTO $dto): array => $dto->toArray(),
                $result->items,
            ),
            message: 'News retrieved successfully.',
            statusCode: 200,
            meta: [
                'resource' => 'news',
                'pagination' => $result->pagination->toArray(),
                'filters' => [
                    'dependency_slug' => $requestDto->dependency_slug,
                    'category_slug' => $requestDto->category_slug,
                    'is_alert' => $requestDto->is_alert,
                    'is_featured' => $requestDto->is_featured,
                    'global_only' => $requestDto->global_only,
                    'search' => $requestDto->search,
                ],
            ],
        );
    }

    public function showBySlug(Request $request): Response
    {
        $requestDto = GetNewsBySlugRequest::fromHttpRequest($request);
        $newsDto = $this->getNewsBySlug->execute($requestDto);

        return $this->presenter->success(
            data: $newsDto->toArray(),
            message: 'News article retrieved successfully.',
            statusCode: 200,
            meta: [
                'resource' => 'news',
                'slug' => $newsDto->slug,
            ],
        );
    }

    public function store(Request $request): Response
    {
        $actor = RequestValidator::requireAuthUser($request);
        $requestDto = CreateNewsRequest::fromHttpRequest($request);
        $newsDto = $this->createNews->execute($requestDto, $actor);

        return $this->presenter->success(
            data: $newsDto->toArray(),
            message: 'News article created successfully.',
            statusCode: 201,
            meta: [
                'resource' => 'news',
                'slug' => $newsDto->slug,
            ],
        );
    }

    public function update(Request $request): Response
    {
        $actor = RequestValidator::requireAuthUser($request);
        $requestDto = UpdateNewsRequest::fromHttpRequest($request);
        $newsDto = $this->updateNews->execute($requestDto, $actor);

        return $this->presenter->success(
            data: $newsDto->toArray(),
            message: 'News article updated successfully.',
            statusCode: 200,
            meta: [
                'resource' => 'news',
                'slug' => $newsDto->slug,
            ],
        );
    }

    public function destroy(Request $request): Response
    {
        $actor = RequestValidator::requireAuthUser($request);
        $slug = RequestValidator::requireValidSlug($request, 'slug', 'slug', 180);
        $this->deleteNews->execute($slug, $actor);

        return $this->presenter->success(
            data: ['slug' => $slug, 'deleted' => true],
            message: 'News article deleted successfully.',
            statusCode: 200,
            meta: ['resource' => 'news'],
        );
    }
}
