<?php

declare(strict_types=1);

namespace App\News\Interfaces\Requests;

use App\News\Application\DTOs\ListNewsRequestDTO;
use App\Shared\Domain\Exceptions\DomainValidationException;
use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Requests\RequestValidator;

final class ListNewsRequest
{
    public static function fromHttpRequest(Request $request): ListNewsRequestDTO
    {
        $dependencySlug = RequestValidator::optionalValidSlug(
            $request->getQueryParam('dependency_slug'),
            'dependency_slug',
            100,
        );
        $categorySlug = RequestValidator::optionalValidSlug(
            $request->getQueryParam('category_slug'),
            'category_slug',
            120,
        );
        $isAlert = RequestValidator::optionalBool($request->getQueryParam('is_alert'), 'is_alert');
        $isFeatured = RequestValidator::optionalBool($request->getQueryParam('is_featured'), 'is_featured');
        $globalOnly = RequestValidator::optionalBool($request->getQueryParam('global_only'), 'global_only');
        $search = RequestValidator::optionalSearchTerm($request->getQueryParam('search'), 'search', 120);
        $pagination = RequestValidator::pagination($request, defaultPerPage: 15, maxPerPage: 100);

        if ($globalOnly === true && $dependencySlug !== null) {
            throw new DomainValidationException(
                'Conflicting news filter parameters.',
                ['global_only' => 'Cannot combine global_only=true with dependency_slug.'],
            );
        }

        return new ListNewsRequestDTO(
            dependency_slug: $dependencySlug,
            category_slug: $categorySlug,
            is_alert: $isAlert,
            is_featured: $isFeatured,
            global_only: $globalOnly,
            search: $search,
            page: $pagination['page'],
            per_page: $pagination['per_page'],
        );
    }
}
