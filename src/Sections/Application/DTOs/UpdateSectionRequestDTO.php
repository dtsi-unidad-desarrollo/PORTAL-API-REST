<?php

declare(strict_types=1);

namespace App\Sections\Application\DTOs;

final readonly class UpdateSectionRequestDTO
{
    /**
     * @param array<string, mixed>|null $metadata
     */
    public function __construct(
        public string $dependency_slug,
        public string $target_section_slug,
        public ?string $slug = null,
        public ?string $title = null,
        public bool $update_subtitle = false,
        public ?string $subtitle = null,
        public ?string $content = null,
        public ?array $metadata = null,
        public ?int $sort_order = null,
        public ?bool $is_visible = null,
    ) {
    }
}
