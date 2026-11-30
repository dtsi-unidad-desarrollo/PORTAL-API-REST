<?php

declare(strict_types=1);

namespace App\News\Application\DTOs;

use DateTimeImmutable;

final readonly class UpdateNewsRequestDTO
{
    public function __construct(
        public string $target_slug,
        public bool $update_dependency_id = false,
        public ?string $dependency_id = null,
        public ?string $category_id = null,
        public ?string $title = null,
        public ?string $slug = null,
        public bool $update_summary = false,
        public ?string $summary = null,
        public ?string $content = null,
        public bool $update_image_url = false,
        public ?string $image_url = null,
        public ?bool $is_alert = null,
        public ?bool $is_featured = null,
        public ?bool $is_published = null,
        public bool $update_published_at = false,
        public ?DateTimeImmutable $published_at = null,
    ) {
    }
}
