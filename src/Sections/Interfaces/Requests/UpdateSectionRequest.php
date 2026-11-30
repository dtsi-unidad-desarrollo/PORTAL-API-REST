<?php

declare(strict_types=1);

namespace App\Sections\Interfaces\Requests;

use App\Sections\Application\DTOs\UpdateSectionRequestDTO;
use App\Shared\Domain\Exceptions\DomainValidationException;
use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Requests\RequestValidator;

final class UpdateSectionRequest
{
    public static function fromHttpRequest(Request $request): UpdateSectionRequestDTO
    {
        $dependencySlug = RequestValidator::requireValidSlug($request, 'slug', 'slug', 100);
        $sectionSlug = RequestValidator::requireValidSlug($request, 'section_slug', 'section_slug', 100);
        $body = $request->getParsedBody();

        $slug = array_key_exists('slug', $body)
            ? RequestValidator::requireBodySlug($body, 'slug', 100)
            : null;
        $title = array_key_exists('title', $body)
            ? RequestValidator::requireNonEmptyString($body, 'title', 255)
            : null;
        $updateSubtitle = array_key_exists('subtitle', $body);
        $subtitle = $updateSubtitle ? RequestValidator::optionalString($body, 'subtitle', 255) : null;
        $content = array_key_exists('content', $body)
            ? (RequestValidator::optionalString($body, 'content', 100000) ?? '')
            : null;
        $metadata = RequestValidator::optionalJsonObject($body, 'metadata');
        $sortOrder = array_key_exists('sort_order', $body)
            ? RequestValidator::optionalInt($body, 'sort_order', 0, 100000)
            : null;
        $isVisible = array_key_exists('is_visible', $body)
            ? RequestValidator::requireBool($body, 'is_visible')
            : null;

        if (
            $slug === null
            && $title === null
            && !$updateSubtitle
            && $content === null
            && $metadata === null
            && $sortOrder === null
            && $isVisible === null
        ) {
            throw new DomainValidationException(
                'Validation failed.',
                ['payload' => 'At least one updatable field must be provided.'],
            );
        }

        return new UpdateSectionRequestDTO(
            dependency_slug: $dependencySlug,
            target_section_slug: $sectionSlug,
            slug: $slug,
            title: $title,
            update_subtitle: $updateSubtitle,
            subtitle: $subtitle,
            content: $content,
            metadata: $metadata,
            sort_order: $sortOrder,
            is_visible: $isVisible,
        );
    }
}
