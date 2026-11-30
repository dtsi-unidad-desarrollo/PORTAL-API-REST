<?php

declare(strict_types=1);

namespace App\Categories\Interfaces\Requests;

use App\Categories\Application\DTOs\UpdateCategoryRequestDTO;
use App\Shared\Domain\Exceptions\DomainValidationException;
use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Requests\RequestValidator;

final class UpdateCategoryRequest
{
    public static function fromHttpRequest(Request $request): UpdateCategoryRequestDTO
    {
        $targetSlug = RequestValidator::requireValidSlug($request, 'slug', 'slug', 120);
        $body = $request->getParsedBody();

        $name = array_key_exists('name', $body)
            ? RequestValidator::requireNonEmptyString($body, 'name', 120)
            : null;
        $slug = array_key_exists('slug', $body)
            ? RequestValidator::requireBodySlug($body, 'slug', 120)
            : null;

        if ($name === null && $slug === null) {
            throw new DomainValidationException(
                'Validation failed.',
                ['payload' => 'At least one of name or slug must be provided.'],
            );
        }

        return new UpdateCategoryRequestDTO(
            target_slug: $targetSlug,
            name: $name,
            slug: $slug,
        );
    }
}
