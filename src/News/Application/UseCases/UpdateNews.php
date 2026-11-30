<?php

declare(strict_types=1);

namespace App\News\Application\UseCases;

use App\Categories\Domain\Repositories\CategoryRepositoryInterface;
use App\Dependencies\Domain\Repositories\DependencyRepositoryInterface;
use App\News\Application\DTOs\NewsResponseDTO;
use App\News\Application\DTOs\UpdateNewsRequestDTO;
use App\News\Domain\Repositories\NewsRepositoryInterface;
use App\Shared\Application\DTOs\AuthenticatedUserDTO;
use App\Shared\Domain\Exceptions\ConflictException;
use App\Shared\Domain\Exceptions\DomainValidationException;
use App\Shared\Domain\Exceptions\EntityNotFoundException;
use App\Shared\Domain\Exceptions\ForbiddenException;
use DateTimeImmutable;

final readonly class UpdateNews
{
    public function __construct(
        private NewsRepositoryInterface $newsRepository,
        private CategoryRepositoryInterface $categoryRepository,
        private DependencyRepositoryInterface $dependencyRepository,
    ) {
    }

    public function execute(UpdateNewsRequestDTO $request, AuthenticatedUserDTO $actor): NewsResponseDTO
    {
        $existing = $this->newsRepository->findBySlug($request->target_slug);
        if ($existing === null) {
            throw EntityNotFoundException::forResource('News', $request->target_slug);
        }

        if (!$actor->canManageDependency($existing->dependencyId)) {
            throw new ForbiddenException('You do not have permission to update this news article.');
        }

        if ($request->update_dependency_id) {
            if (!$actor->isSuperAdmin() && $request->dependency_id !== $existing->dependencyId) {
                throw new ForbiddenException('Only super_admin can reassign dependency_id on news articles.');
            }
            if ($request->dependency_id !== null && $this->dependencyRepository->findById($request->dependency_id) === null) {
                throw new DomainValidationException(
                    'Validation failed.',
                    ['dependency_id' => 'Referenced dependency_id does not exist.'],
                );
            }
        }

        if ($request->category_id !== null && $this->categoryRepository->findById($request->category_id) === null) {
            throw new DomainValidationException(
                'Validation failed.',
                ['category_id' => 'Referenced category_id does not exist.'],
            );
        }

        if ($request->slug !== null && $request->slug !== $existing->slug) {
            $duplicate = $this->newsRepository->findBySlug($request->slug);
            if ($duplicate !== null && $duplicate->id !== $existing->id) {
                throw new ConflictException(sprintf('News slug "%s" already exists.', $request->slug));
            }
        }

        $updatePublishedAt = $request->update_published_at;
        $publishedAt = $request->published_at;
        if ($request->is_published === true && !$updatePublishedAt && $existing->publishedAt === null) {
            $updatePublishedAt = true;
            $publishedAt = new DateTimeImmutable();
        }

        $updated = $this->newsRepository->update(
            id: $existing->id,
            updateDependencyId: $request->update_dependency_id,
            dependencyId: $request->dependency_id,
            categoryId: $request->category_id,
            title: $request->title,
            slug: $request->slug,
            updateSummary: $request->update_summary,
            summary: $request->summary,
            content: $request->content,
            updateImageUrl: $request->update_image_url,
            imageUrl: $request->image_url,
            isAlert: $request->is_alert,
            isFeatured: $request->is_featured,
            isPublished: $request->is_published,
            updatePublishedAt: $updatePublishedAt,
            publishedAt: $publishedAt,
        );

        if ($updated === null) {
            throw EntityNotFoundException::forResource('News', $request->target_slug);
        }

        return NewsResponseDTO::fromEntity($updated);
    }
}
