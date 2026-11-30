<?php

declare(strict_types=1);

namespace App\Categories\Application\DTOs;

final readonly class UpdateCategoryRequestDTO
{
    public function __construct(
        public string $target_slug,
        public ?string $name = null,
        public ?string $slug = null,
    ) {
    }
}
