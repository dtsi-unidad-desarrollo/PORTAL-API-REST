<?php

declare(strict_types=1);

namespace App\Categories\Domain\Entities;

use App\Shared\Domain\Exceptions\DomainValidationException;

final readonly class Category
{
    public function __construct(
        public string $id,
        public string $name,
        public string $slug,
    ) {
        if (trim($this->id) === '' || trim($this->name) === '' || trim($this->slug) === '') {
            throw new DomainValidationException('Category entity requires non-empty id, name, and slug.');
        }
    }
}
