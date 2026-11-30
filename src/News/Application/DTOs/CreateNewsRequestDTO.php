<?php

declare(strict_types=1);

namespace App\News\Application\DTOs;

use DateTimeImmutable;

final readonly class CreateNewsRequestDTO
{
    public function __construct(
        public bool $has_dependency_id,
        public ?string $dependency_id,
        public string $category_id,
        public string $title,
        public string $slug,
        public ?string $summary,
        public string $content,
        public ?string $image_url,
        public bool $is_alert,
        public bool $is_featured,
        public bool $is_published,
        public ?DateTimeImmutable $published_at,
    ) {
    }
}
