<?php

declare(strict_types=1);

namespace App\Application\DTOs;

final readonly class GetDependencyBySlugRequestDTO
{
    public function __construct(
        public string $slug,
    ) {
    }
}
