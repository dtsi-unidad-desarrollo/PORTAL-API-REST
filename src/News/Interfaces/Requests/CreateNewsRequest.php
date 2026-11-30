<?php

declare(strict_types=1);

namespace App\News\Interfaces\Requests;

use App\News\Application\DTOs\CreateNewsRequestDTO;
use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Requests\RequestValidator;

final class CreateNewsRequest
{
    public static function fromHttpRequest(Request $request): CreateNewsRequestDTO
    {
        $body = $request->getParsedBody();

        $hasDependencyId = array_key_exists('dependency_id', $body);
        $dependencyId = $hasDependencyId
            ? RequestValidator::optionalUuid($body['dependency_id'], 'dependency_id')
            : null;

        $categoryIdRaw = RequestValidator::requireNonEmptyString($body, 'category_id', 64);
        $categoryId = RequestValidator::requireValidUuid($categoryIdRaw, 'category_id');

        return new CreateNewsRequestDTO(
            has_dependency_id: $hasDependencyId,
            dependency_id: $dependencyId,
            category_id: $categoryId,
            title: RequestValidator::requireNonEmptyString($body, 'title', 255),
            slug: RequestValidator::requireBodySlug($body, 'slug', 180),
            summary: RequestValidator::optionalString($body, 'summary', 2000),
            content: RequestValidator::requireNonEmptyString($body, 'content', 100000),
            image_url: RequestValidator::optionalUrlOrPath($body, 'image_url', 1000),
            is_alert: RequestValidator::requireBool($body, 'is_alert', false),
            is_featured: RequestValidator::requireBool($body, 'is_featured', false),
            is_published: RequestValidator::requireBool($body, 'is_published', false),
            published_at: RequestValidator::optionalIsoDateTime($body, 'published_at'),
        );
    }
}
