<?php

declare(strict_types=1);

namespace App\Dependencies\Application\DTOs;

use App\Dependencies\Domain\Entities\Dependency;
use DateTimeInterface;
use stdClass;

final readonly class DependencyResponseDTO
{
    /**
     * @param array<string, mixed> $theme
     * @param array<string, mixed> $contact_info
     */
    public function __construct(
        public string $id,
        public string $slug,
        public string $name,
        public ?string $acronym,
        public ?string $description,
        public bool $is_main,
        public bool $is_active,
        public array $theme,
        public array $contact_info,
        public string $created_at,
        public string $updated_at,
    ) {
    }

    public static function fromEntity(Dependency $dependency): self
    {
        return new self(
            id: $dependency->id,
            slug: $dependency->slug,
            name: $dependency->name,
            acronym: $dependency->acronym,
            description: $dependency->description,
            is_main: $dependency->isMain,
            is_active: $dependency->isActive,
            theme: $dependency->theme,
            contact_info: $dependency->contactInfo,
            created_at: $dependency->createdAt->format(DateTimeInterface::ATOM),
            updated_at: $dependency->updatedAt->format(DateTimeInterface::ATOM),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'acronym' => $this->acronym,
            'description' => $this->description,
            'is_main' => $this->is_main,
            'is_active' => $this->is_active,
            'theme' => $this->theme === [] ? new stdClass() : $this->theme,
            'contact_info' => $this->contact_info === [] ? new stdClass() : $this->contact_info,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
