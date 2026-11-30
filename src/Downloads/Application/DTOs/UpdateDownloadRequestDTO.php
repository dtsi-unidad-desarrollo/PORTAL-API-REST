<?php

declare(strict_types=1);

namespace App\Downloads\Application\DTOs;

final readonly class UpdateDownloadRequestDTO
{
    public function __construct(
        public string $dependency_slug,
        public string $id,
        public ?string $title = null,
        public bool $update_description = false,
        public ?string $description = null,
        public ?string $file_url = null,
        public ?string $file_format = null,
        public ?int $file_size_bytes = null,
        public ?int $sort_order = null,
        public ?bool $is_active = null,
    ) {
    }
}
