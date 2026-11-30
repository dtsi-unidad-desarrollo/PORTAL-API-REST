<?php

declare(strict_types=1);

namespace App\Sections\Application\DTOs;

use App\Sections\Domain\Entities\Section;
use DateTimeInterface;
use stdClass;

final readonly class SectionResponseDTO
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public string $id,
        public string $dependency_id,
        public string $slug,
        public string $title,
        public ?string $subtitle,
        public string $content,
        public array $metadata,
        public int $sort_order,
        public bool $is_visible,
        public string $created_at,
        public string $updated_at,
    ) {
    }

    public static function fromEntity(Section $section): self
    {
        return new self(
            id: $section->id,
            dependency_id: $section->dependencyId,
            slug: $section->slug,
            title: $section->title,
            subtitle: $section->subtitle,
            content: $section->content,
            metadata: $section->metadata,
            sort_order: $section->sortOrder,
            is_visible: $section->isVisible,
            created_at: $section->createdAt->format(DateTimeInterface::ATOM),
            updated_at: $section->updatedAt->format(DateTimeInterface::ATOM),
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
            'slug' => $this->slug,
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'content' => $this->content,
            'metadata' => $this->metadata === [] ? new stdClass() : $this->metadata,
            'sort_order' => $this->sort_order,
            'is_visible' => $this->is_visible,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
