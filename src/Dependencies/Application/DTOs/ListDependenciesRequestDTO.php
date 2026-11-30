<?php

declare(strict_types=1);

namespace App\Dependencies\Application\DTOs;

final readonly class ListDependenciesRequestDTO
{
    public function __construct(
        public ?bool $is_main = null,
    ) {
    }
}
