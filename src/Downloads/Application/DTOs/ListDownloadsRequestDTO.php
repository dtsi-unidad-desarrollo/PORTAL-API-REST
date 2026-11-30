<?php

declare(strict_types=1);

namespace App\Downloads\Application\DTOs;

final readonly class ListDownloadsRequestDTO
{
    public function __construct(
        public string $dependency_slug,
        public ?string $file_format = null,
    ) {
    }
}
