<?php

declare(strict_types=1);

namespace App\Dependencies\Application\DTOs;

final readonly class UpdateDependencyRequestDTO
{
    /**
     * @param array<string, mixed>|null $theme
     * @param array<string, mixed>|null $contact_info
     */
    public function __construct(
        public string $target_slug,
        public ?string $slug = null,
        public ?string $name = null,
        public bool $update_acronym = false,
        public ?string $acronym = null,
        public bool $update_description = false,
        public ?string $description = null,
        public ?bool $is_main = null,
        public ?bool $is_active = null,
        public ?array $theme = null,
        public ?array $contact_info = null,
    ) {
    }
}
