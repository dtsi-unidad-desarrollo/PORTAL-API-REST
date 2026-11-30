<?php

declare(strict_types=1);

namespace App\News\Application\DTOs;

final readonly class ListNewsRequestDTO
{
    public function __construct(
        public ?string $dependency_slug = null,
        public ?string $category_slug = null,
        public ?bool $is_alert = null,
        public ?bool $is_featured = null,
        public ?bool $global_only = null,
        public ?string $search = null,
        public int $page = 1,
        public int $per_page = 15,
    ) {
    }
}
