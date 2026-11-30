<?php

declare(strict_types=1);

namespace App\TeamMembers\Domain\Entities;

use App\Shared\Domain\Exceptions\DomainValidationException;
use DateTimeImmutable;

final readonly class TeamMember
{
    public function __construct(
        public string $id,
        public string $dependencyId,
        public string $fullName,
        public string $position,
        public ?string $bio,
        public ?string $photoUrl,
        public bool $isFounder,
        public int $sortOrder,
        public bool $isActive,
        public DateTimeImmutable $createdAt,
    ) {
        if (trim($this->id) === '' || trim($this->dependencyId) === '' || trim($this->fullName) === '' || trim($this->position) === '') {
            throw new DomainValidationException('TeamMember entity requires non-empty id, dependency_id, full_name, and position.');
        }
    }
}
