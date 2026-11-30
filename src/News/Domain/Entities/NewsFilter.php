<?php

declare(strict_types=1);

namespace App\News\Domain\Entities;

final readonly class NewsFilter
{
    public function __construct(
        public ?string $dependencySlug = null,
        public ?string $categorySlug = null,
        public ?bool $isAlert = null,
        public ?bool $isFeatured = null,
        public ?bool $globalOnly = null,
        public ?string $search = null,
        public int $page = 1,
        public int $perPage = 15,
    ) {
    }
}
