<?php

declare(strict_types=1);

namespace App\Sections\Application\DTOs;

final readonly class GetDependencySectionsRequestDTO
{
    public function __construct(
        public string $dependency_slug,
    ) {
    }
}
