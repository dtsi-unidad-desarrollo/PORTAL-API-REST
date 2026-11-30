<?php

declare(strict_types=1);

namespace App\Downloads\Application\DTOs;

use App\Downloads\Domain\Entities\Download;
use DateTimeInterface;

final readonly class DownloadResponseDTO
{
    public function __construct(
        public string $id,
        public string $dependency_id,
        public string $title,
        public ?string $description,
        public string $file_url,
        public string $file_format,
        public int $file_size_bytes,
        public int $sort_order,
        public bool $is_active,
        public string $created_at,
    ) {
    }

    public static function fromEntity(Download $download): self
    {
        return new self(
            id: $download->id,
            dependency_id: $download->dependencyId,
            title: $download->title,
            description: $download->description,
            file_url: $download->fileUrl,
            file_format: $download->fileFormat,
            file_size_bytes: $download->fileSizeBytes,
            sort_order: $download->sortOrder,
            is_active: $download->isActive,
            created_at: $download->createdAt->format(DateTimeInterface::ATOM),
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
            'title' => $this->title,
            'description' => $this->description,
            'file_url' => $this->file_url,
            'file_format' => $this->file_format,
            'file_size_bytes' => $this->file_size_bytes,
            'sort_order' => $this->sort_order,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at,
        ];
    }
}
