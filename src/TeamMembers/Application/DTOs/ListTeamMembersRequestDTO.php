<?php

declare(strict_types=1);

namespace App\TeamMembers\Application\DTOs;

final readonly class ListTeamMembersRequestDTO
{
    public function __construct(
        public string $dependency_slug,
        public ?bool $is_founder = null,
    ) {
    }
}
