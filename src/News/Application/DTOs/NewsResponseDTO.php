<?php

declare(strict_types=1);

namespace App\News\Application\DTOs;

use App\News\Domain\Entities\News;
use DateTimeInterface;

final readonly class NewsResponseDTO
{
    /**
     * @param array{id: string, name: string, slug: string}                             $category
     * @param array{id: string, slug: string, name: string, acronym: ?string}|null      $dependency
     */
    public function __construct(
        public string $id,
        public ?string $dependency_id,
        public string $category_id,
        public string $title,
        public string $slug,
        public ?string $summary,
        public string $content,
        public ?string $image_url,
        public bool $is_alert,
        public bool $is_featured,
        public bool $is_published,
        public ?string $published_at,
        public string $created_at,
        public string $updated_at,
        public array $category,
        public ?array $dependency,
    ) {
    }

    public static function fromEntity(News $news): self
    {
        $dependency = $news->dependencyId !== null && $news->dependencySlug !== null && $news->dependencyName !== null
            ? [
                'id' => $news->dependencyId,
                'slug' => $news->dependencySlug,
                'name' => $news->dependencyName,
                'acronym' => $news->dependencyAcronym,
            ]
            : null;

        return new self(
            id: $news->id,
            dependency_id: $news->dependencyId,
            category_id: $news->categoryId,
            title: $news->title,
            slug: $news->slug,
            summary: $news->summary,
            content: $news->content,
            image_url: $news->imageUrl,
            is_alert: $news->isAlert,
            is_featured: $news->isFeatured,
            is_published: $news->isPublished,
            published_at: $news->publishedAt?->format(DateTimeInterface::ATOM),
            created_at: $news->createdAt->format(DateTimeInterface::ATOM),
            updated_at: $news->updatedAt->format(DateTimeInterface::ATOM),
            category: [
                'id' => $news->categoryId,
                'name' => $news->categoryName,
                'slug' => $news->categorySlug,
            ],
            dependency: $dependency,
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
            'category_id' => $this->category_id,
            'title' => $this->title,
            'slug' => $this->slug,
            'summary' => $this->summary,
            'content' => $this->content,
            'image_url' => $this->image_url,
            'is_alert' => $this->is_alert,
            'is_featured' => $this->is_featured,
            'is_published' => $this->is_published,
            'published_at' => $this->published_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'category' => $this->category,
            'dependency' => $this->dependency,
        ];
    }
}
