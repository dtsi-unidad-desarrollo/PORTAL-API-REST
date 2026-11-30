<?php

declare(strict_types=1);

namespace App\News\Application\DTOs;

final readonly class GetNewsBySlugRequestDTO
{
    public function __construct(
        public string $slug,
    ) {
    }
}
