<?php

declare(strict_types=1);

namespace App\TeamMembers\Application\DTOs;

use App\TeamMembers\Domain\Entities\TeamMember;
use DateTimeInterface;

final readonly class TeamMemberResponseDTO
{
    public function __construct(
        public string $id,
        public string $dependency_id,
        public string $full_name,
        public string $position,
        public ?string $bio,
        public ?string $photo_url,
        public bool $is_founder,
        public int $sort_order,
        public bool $is_active,
        public string $created_at,
    ) {
    }

    public static function fromEntity(TeamMember $teamMember): self
    {
        return new self(
            id: $teamMember->id,
            dependency_id: $teamMember->dependencyId,
            full_name: $teamMember->fullName,
            position: $teamMember->position,
            bio: $teamMember->bio,
            photo_url: $teamMember->photoUrl,
            is_founder: $teamMember->isFounder,
            sort_order: $teamMember->sortOrder,
            is_active: $teamMember->isActive,
            created_at: $teamMember->createdAt->format(DateTimeInterface::ATOM),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'dependency_id' => $this->dependency_id,
            'full_name' => $this->full_name,
            'position' => $this->position,
            'bio' => $this->bio,
            'photo_url' => $this->photo_url,
            'is_founder' => $this->is_founder,
            'sort_order' => $this->sort_order,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at,
        ];
    }
}
