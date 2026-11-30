<?php

declare(strict_types=1);

namespace App\Categories\Application\DTOs;

final readonly class CreateCategoryRequestDTO
{
    public function __construct(
        public string $name,
        public string $slug,
    ) {
    }
}
