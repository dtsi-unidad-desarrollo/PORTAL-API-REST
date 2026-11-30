<?php

declare(strict_types=1);

namespace App\TeamMembers\Application\DTOs;

final readonly class CreateTeamMemberRequestDTO
{
    public function __construct(
        public string $dependency_slug,
        public string $full_name,
        public string $position,
        public ?string $bio,
        public ?string $photo_url,
        public bool $is_founder,
        public int $sort_order,
        public bool $is_active,
    ) {
    }
}
