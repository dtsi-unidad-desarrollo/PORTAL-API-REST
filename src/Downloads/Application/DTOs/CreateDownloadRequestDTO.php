<?php

declare(strict_types=1);

namespace App\Downloads\Application\DTOs;

final readonly class CreateDownloadRequestDTO
{
    public function __construct(
        public string $dependency_slug,
        public string $title,
        public ?string $description,
        public string $file_url,
        public string $file_format,
        public int $file_size_bytes,
        public int $sort_order,
        public bool $is_active,
    ) {
    }
}
