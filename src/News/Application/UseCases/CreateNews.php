<?php

declare(strict_types=1);

namespace App\News\Application\UseCases;

use App\Categories\Domain\Repositories\CategoryRepositoryInterface;
use App\Dependencies\Domain\Repositories\DependencyRepositoryInterface;
use App\News\Application\DTOs\CreateNewsRequestDTO;
use App\News\Application\DTOs\NewsResponseDTO;
use App\News\Domain\Repositories\NewsRepositoryInterface;
use App\Shared\Application\DTOs\AuthenticatedUserDTO;
use App\Shared\Domain\Exceptions\ConflictException;
use App\Shared\Domain\Exceptions\DomainValidationException;
use App\Shared\Domain\Exceptions\ForbiddenException;
use DateTimeImmutable;

final readonly class CreateNews
{
    public function __construct(
        private NewsRepositoryInterface $newsRepository,
        private CategoryRepositoryInterface $categoryRepository,
        private DependencyRepositoryInterface $dependencyRepository,
    ) {
    }

    public function execute(CreateNewsRequestDTO $request, AuthenticatedUserDTO $actor): NewsResponseDTO
    {
        if ($this->categoryRepository->findById($request->category_id) === null) {
            throw new DomainValidationException(
                'Validation failed.',
                ['category_id' => 'Referenced category_id does not exist.'],
            );
        }

        if ($actor->isSuperAdmin()) {
            $targetDependencyId = $request->dependency_id;
        } else {
            if ($request->has_dependency_id && $request->dependency_id !== $actor->dependency_id) {
                throw new ForbiddenException('You can only create news within your assigned dependency scope.');
            }
            $targetDependencyId = $actor->dependency_id;
        }

        if ($targetDependencyId !== null && $this->dependencyRepository->findById($targetDependencyId) === null) {
            throw new DomainValidationException(
                'Validation failed.',
                ['dependency_id' => 'Referenced dependency_id does not exist.'],
            );
        }

        if ($this->newsRepository->findBySlug($request->slug) !== null) {
            throw new ConflictException(sprintf('News slug "%s" already exists.', $request->slug));
        }

        $publishedAt = $request->published_at;
        if ($request->is_published && $publishedAt === null) {
            $publishedAt = new DateTimeImmutable();
        }

        $created = $this->newsRepository->create(
            dependencyId: $targetDependencyId,
            categoryId: $request->category_id,
            title: $request->title,
            slug: $request->slug,
            summary: $request->summary,
            content: $request->content,
            imageUrl: $request->image_url,
            isAlert: $request->is_alert,
            isFeatured: $request->is_featured,
            isPublished: $request->is_published,
            publishedAt: $publishedAt,
        );

        return NewsResponseDTO::fromEntity($created);
    }
}
