<?php

declare(strict_types=1);

namespace App\Downloads\Domain\Entities;

use App\Shared\Domain\Exceptions\DomainValidationException;
use DateTimeImmutable;

final readonly class Download
{
    public function __construct(
        public string $id,
        public string $dependencyId,
        public string $title,
        public ?string $description,
        public string $fileUrl,
        public string $fileFormat,
        public int $fileSizeBytes,
        public int $sortOrder,
        public bool $isActive,
        public DateTimeImmutable $createdAt,
    ) {
        if (trim($this->id) === '' || trim($this->dependencyId) === '' || trim($this->title) === '' || trim($this->fileUrl) === '') {
            throw new DomainValidationException('Download entity requires non-empty id, dependency_id, title, and file_url.');
        }

        if ($this->fileSizeBytes < 0) {
            throw new DomainValidationException('Download file_size_bytes cannot be negative.');
        }
    }
}
