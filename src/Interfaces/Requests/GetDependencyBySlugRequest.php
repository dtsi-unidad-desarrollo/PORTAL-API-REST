<?php

declare(strict_types=1);

namespace App\Interfaces\Requests;

use App\Application\DTOs\GetDependencyBySlugRequestDTO;
use App\Domain\Exceptions\DomainValidationException;
use App\Interfaces\Http\Request;

final class GetDependencyBySlugRequest
{
    public static function fromHttpRequest(Request $request): GetDependencyBySlugRequestDTO
    {
        $rawSlug = trim((string) ($request->getRouteParam('slug') ?? ''));

        if ($rawSlug === '' || strlen($rawSlug) > 100 || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $rawSlug) !== 1) {
            throw new DomainValidationException(
                'Invalid dependency slug parameter.',
                [
                    'slug' => 'Slug must be 1 to 100 characters of lowercase letters, numbers, and hyphens.',
                ],
            );
        }

        return new GetDependencyBySlugRequestDTO(slug: $rawSlug);
    }
}
