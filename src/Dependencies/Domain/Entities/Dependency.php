<?php

declare(strict_types=1);

namespace App\Dependencies\Domain\Entities;

use App\Shared\Domain\Exceptions\DomainValidationException;
use DateTimeImmutable;

final readonly class Dependency
{
    /**
     * @param array<string, mixed> $theme
     * @param array<string, mixed> $contactInfo
     */
    public function __construct(
        public string $id,
        public string $slug,
        public string $name,
        public ?string $acronym,
        public ?string $description,
        public bool $isMain,
        public bool $isActive,
        public array $theme,
        public array $contactInfo,
        public DateTimeImmutable $createdAt,
        public DateTimeImmutable $updatedAt,
    ) {
        if (trim($this->id) === '' || trim($this->slug) === '' || trim($this->name) === '') {
            throw new DomainValidationException('Dependency entity requires non-empty id, slug, and name.');
        }
    }
}
