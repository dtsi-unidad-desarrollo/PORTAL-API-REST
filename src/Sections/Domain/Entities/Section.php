<?php

declare(strict_types=1);

namespace App\Sections\Domain\Entities;

use App\Shared\Domain\Exceptions\DomainValidationException;
use DateTimeImmutable;

final readonly class Section
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public string $id,
        public string $dependencyId,
        public string $slug,
        public string $title,
        public ?string $subtitle,
        public string $content,
        public array $metadata,
        public int $sortOrder,
        public bool $isVisible,
        public DateTimeImmutable $createdAt,
        public DateTimeImmutable $updatedAt,
    ) {
        if (trim($this->id) === '' || trim($this->dependencyId) === '' || trim($this->slug) === '' || trim($this->title) === '') {
            throw new DomainValidationException('Section entity requires non-empty id, dependency_id, slug, and title.');
        }
    }
}
