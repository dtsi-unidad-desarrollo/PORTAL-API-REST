<?php

declare(strict_types=1);

namespace App\TeamMembers\Application\DTOs;

final readonly class UpdateTeamMemberRequestDTO
{
    public function __construct(
        public string $dependency_slug,
        public string $id,
        public ?string $full_name = null,
        public ?string $position = null,
        public bool $update_bio = false,
        public ?string $bio = null,
        public bool $update_photo_url = false,
        public ?string $photo_url = null,
        public ?bool $is_founder = null,
        public ?int $sort_order = null,
        public ?bool $is_active = null,
    ) {
    }
}
