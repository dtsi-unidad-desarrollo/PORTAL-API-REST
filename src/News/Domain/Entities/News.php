<?php

declare(strict_types=1);

namespace App\News\Domain\Entities;

use App\Shared\Domain\Exceptions\DomainValidationException;
use DateTimeImmutable;

final readonly class News
{
    public function __construct(
        public string $id,
        public ?string $dependencyId,
        public string $categoryId,
        public string $title,
        public string $slug,
        public ?string $summary,
        public string $content,
        public ?string $imageUrl,
        public bool $isAlert,
        public bool $isFeatured,
        public bool $isPublished,
        public ?DateTimeImmutable $publishedAt,
        public DateTimeImmutable $createdAt,
        public DateTimeImmutable $updatedAt,
        public string $categoryName,
        public string $categorySlug,
        public ?string $dependencySlug = null,
        public ?string $dependencyName = null,
        public ?string $dependencyAcronym = null,
    ) {
        if (
            trim($this->id) === ''
            || trim($this->categoryId) === ''
            || trim($this->title) === ''
            || trim($this->slug) === ''
            || trim($this->content) === ''
        ) {
            throw new DomainValidationException('News entity requires non-empty id, category_id, title, slug, and content.');
        }
    }
}
