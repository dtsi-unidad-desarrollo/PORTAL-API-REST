<?php

declare(strict_types=1);

namespace App\Sections\Interfaces\Requests;

use App\Sections\Application\DTOs\CreateSectionRequestDTO;
use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Requests\RequestValidator;

final class CreateSectionRequest
{
    public static function fromHttpRequest(Request $request): CreateSectionRequestDTO
    {
        $dependencySlug = RequestValidator::requireValidSlug($request, 'slug', 'slug', 100);
        $body = $request->getParsedBody();

        return new CreateSectionRequestDTO(
            dependency_slug: $dependencySlug,
            slug: RequestValidator::requireBodySlug($body, 'slug', 100),
            title: RequestValidator::requireNonEmptyString($body, 'title', 255),
            subtitle: RequestValidator::optionalString($body, 'subtitle', 255),
            content: RequestValidator::optionalString($body, 'content', 100000) ?? '',
            metadata: RequestValidator::optionalJsonObject($body, 'metadata') ?? [],
            sort_order: RequestValidator::optionalInt($body, 'sort_order', 0, 100000, 0) ?? 0,
            is_visible: RequestValidator::requireBool($body, 'is_visible', true),
        );
    }
}
