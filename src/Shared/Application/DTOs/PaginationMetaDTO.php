<?php

declare(strict_types=1);

namespace App\Shared\Application\DTOs;

final readonly class PaginationMetaDTO
{
    public function __construct(
        public int $page,
        public int $per_page,
        public int $total,
        public int $total_pages,
        public bool $has_next_page,
        public bool $has_previous_page,
    ) {
    }

    public static function create(int $page, int $perPage, int $total): self
    {
        $totalPages = $total > 0 ? (int) ceil($total / $perPage) : 0;

        return new self(
            page: $page,
            per_page: $perPage,
            total: $total,
            total_pages: $totalPages,
            has_next_page: $page < $totalPages,
            has_previous_page: $page > 1 && $totalPages > 0,
        );
    }

    /**
     * @return array<string, int|bool>
     */
    public function toArray(): array
    {
        return [
            'page' => $this->page,
            'per_page' => $this->per_page,
            'total' => $this->total,
            'total_pages' => $this->total_pages,
            'has_next_page' => $this->has_next_page,
            'has_previous_page' => $this->has_previous_page,
        ];
    }
}
