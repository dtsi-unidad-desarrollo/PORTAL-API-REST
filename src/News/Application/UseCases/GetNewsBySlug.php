<?php

declare(strict_types=1);

namespace App\News\Application\UseCases;

use App\News\Application\DTOs\GetNewsBySlugRequestDTO;
use App\News\Application\DTOs\NewsResponseDTO;
use App\News\Domain\Repositories\NewsRepositoryInterface;
use App\Shared\Domain\Exceptions\EntityNotFoundException;

final readonly class GetNewsBySlug
{
    public function __construct(
        private NewsRepositoryInterface $newsRepository,
    ) {
    }

    public function execute(GetNewsBySlugRequestDTO $request): NewsResponseDTO
    {
        $news = $this->newsRepository->findPublishedBySlug($request->slug);

        if ($news === null) {
            throw EntityNotFoundException::forResource('News', $request->slug);
        }

        return NewsResponseDTO::fromEntity($news);
    }
}
