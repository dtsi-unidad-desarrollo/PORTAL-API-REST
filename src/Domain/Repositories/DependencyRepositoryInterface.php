<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\Dependency;

interface DependencyRepositoryInterface
{
    public function findActiveBySlug(string $slug): ?Dependency;

    public function findBySlug(string $slug): ?Dependency;
}
