<?php

declare(strict_types=1);

namespace App\News\Application\DTOs;

use App\Shared\Application\DTOs\PaginationMetaDTO;

final readonly class ListNewsResultDTO
{
    /**
     * @param list<NewsResponseDTO> $items
     */
    public function __construct(
        public array $items,
        public PaginationMetaDTO $pagination,
    ) {
    }
}
