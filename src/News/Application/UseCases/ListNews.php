<?php

declare(strict_types=1);

namespace App\News\Application\UseCases;

use App\News\Application\DTOs\ListNewsRequestDTO;
use App\News\Application\DTOs\ListNewsResultDTO;
use App\News\Application\DTOs\NewsResponseDTO;
use App\News\Domain\Entities\News;
use App\News\Domain\Entities\NewsFilter;
use App\News\Domain\Repositories\NewsRepositoryInterface;
use App\Shared\Application\DTOs\PaginationMetaDTO;

final readonly class ListNews
{
    public function __construct(
        private NewsRepositoryInterface $newsRepository,
    ) {
    }

    public function execute(ListNewsRequestDTO $request): ListNewsResultDTO
    {
        $filter = new NewsFilter(
            dependencySlug: $request->dependency_slug,
            categorySlug: $request->category_slug,
            isAlert: $request->is_alert,
            isFeatured: $request->is_featured,
            globalOnly: $request->global_only,
            search: $request->search,
            page: $request->page,
            perPage: $request->per_page,
        );

        $result = $this->newsRepository->findPublishedPaginated($filter);

        $items = array_map(
            static fn (News $news): NewsResponseDTO => NewsResponseDTO::fromEntity($news),
            $result['items'],
        );

        $pagination = PaginationMetaDTO::create(
            page: $request->page,
            perPage: $request->per_page,
            total: $result['total'],
        );

        return new ListNewsResultDTO(
            items: $items,
            pagination: $pagination,
        );
    }
}
