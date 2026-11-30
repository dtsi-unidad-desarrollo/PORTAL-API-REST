<?php

declare(strict_types=1);

namespace App\Dependencies\Application\DTOs;

final readonly class CreateDependencyRequestDTO
{
    /**
     * @param array<string, mixed> $theme
     * @param array<string, mixed> $contact_info
     */
    public function __construct(
        public string $slug,
        public string $name,
        public ?string $acronym,
        public ?string $description,
        public bool $is_main,
        public bool $is_active,
        public array $theme,
        public array $contact_info,
    ) {
    }
}
