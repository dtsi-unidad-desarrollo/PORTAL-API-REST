<?php

declare(strict_types=1);

namespace App\News\Interfaces\Requests;

use App\News\Application\DTOs\UpdateNewsRequestDTO;
use App\Shared\Domain\Exceptions\DomainValidationException;
use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Requests\RequestValidator;

final class UpdateNewsRequest
{
    public static function fromHttpRequest(Request $request): UpdateNewsRequestDTO
    {
        $targetSlug = RequestValidator::requireValidSlug($request, 'slug', 'slug', 180);
        $body = $request->getParsedBody();

        $updateDependencyId = array_key_exists('dependency_id', $body);
        $dependencyId = $updateDependencyId
            ? RequestValidator::optionalUuid($body['dependency_id'], 'dependency_id')
            : null;

        $categoryId = null;
        if (array_key_exists('category_id', $body)) {
            $categoryIdRaw = RequestValidator::requireNonEmptyString($body, 'category_id', 64);
            $categoryId = RequestValidator::requireValidUuid($categoryIdRaw, 'category_id');
        }

        $title = array_key_exists('title', $body)
            ? RequestValidator::requireNonEmptyString($body, 'title', 255)
            : null;
        $slug = array_key_exists('slug', $body)
            ? RequestValidator::requireBodySlug($body, 'slug', 180)
            : null;
        $updateSummary = array_key_exists('summary', $body);
        $summary = $updateSummary ? RequestValidator::optionalString($body, 'summary', 2000) : null;
        $content = array_key_exists('content', $body)
            ? RequestValidator::requireNonEmptyString($body, 'content', 100000)
            : null;
        $updateImageUrl = array_key_exists('image_url', $body);
        $imageUrl = $updateImageUrl ? RequestValidator::optionalUrlOrPath($body, 'image_url', 1000) : null;
        $isAlert = array_key_exists('is_alert', $body)
            ? RequestValidator::requireBool($body, 'is_alert')
            : null;
        $isFeatured = array_key_exists('is_featured', $body)
            ? RequestValidator::requireBool($body, 'is_featured')
            : null;
        $isPublished = array_key_exists('is_published', $body)
            ? RequestValidator::requireBool($body, 'is_published')
            : null;
        $updatePublishedAt = array_key_exists('published_at', $body);
        $publishedAt = $updatePublishedAt
            ? RequestValidator::optionalIsoDateTime($body, 'published_at')
            : null;

        if (
            !$updateDependencyId
            && $categoryId === null
            && $title === null
            && $slug === null
            && !$updateSummary
            && $content === null
            && !$updateImageUrl
            && $isAlert === null
            && $isFeatured === null
            && $isPublished === null
            && !$updatePublishedAt
        ) {
            throw new DomainValidationException(
                'Validation failed.',
                ['payload' => 'At least one updatable field must be provided.'],
            );
        }

        return new UpdateNewsRequestDTO(
            target_slug: $targetSlug,
            update_dependency_id: $updateDependencyId,
            dependency_id: $dependencyId,
            category_id: $categoryId,
            title: $title,
            slug: $slug,
            update_summary: $updateSummary,
            summary: $summary,
            content: $content,
            update_image_url: $updateImageUrl,
            image_url: $imageUrl,
            is_alert: $isAlert,
            is_featured: $isFeatured,
            is_published: $isPublished,
            update_published_at: $updatePublishedAt,
            published_at: $publishedAt,
        );
    }
}
