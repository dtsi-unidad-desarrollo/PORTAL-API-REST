<?php

declare(strict_types=1);

namespace App\Sections\Application\DTOs;

final readonly class CreateSectionRequestDTO
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public string $dependency_slug,
        public string $slug,
        public string $title,
        public ?string $subtitle,
        public string $content,
        public array $metadata,
        public int $sort_order,
        public bool $is_visible,
    ) {
    }
}
