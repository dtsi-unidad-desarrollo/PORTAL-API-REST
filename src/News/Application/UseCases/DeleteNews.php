<?php

declare(strict_types=1);

namespace App\News\Application\UseCases;

use App\News\Domain\Repositories\NewsRepositoryInterface;
use App\Shared\Application\DTOs\AuthenticatedUserDTO;
use App\Shared\Domain\Exceptions\EntityNotFoundException;
use App\Shared\Domain\Exceptions\ForbiddenException;

final readonly class DeleteNews
{
    public function __construct(
        private NewsRepositoryInterface $newsRepository,
    ) {
    }

    public function execute(string $slug, AuthenticatedUserDTO $actor): void
    {
        $existing = $this->newsRepository->findBySlug($slug);
        if ($existing === null) {
            throw EntityNotFoundException::forResource('News', $slug);
        }

        if (!$actor->canManageDependency($existing->dependencyId)) {
            throw new ForbiddenException('You do not have permission to delete this news article.');
        }

        $this->newsRepository->delete($existing->id);
    }
}
