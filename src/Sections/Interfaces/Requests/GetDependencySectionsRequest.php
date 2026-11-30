<?php

declare(strict_types=1);

namespace App\Sections\Interfaces\Requests;

use App\Sections\Application\DTOs\GetDependencySectionsRequestDTO;
use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Requests\RequestValidator;

final class GetDependencySectionsRequest
{
    public static function fromHttpRequest(Request $request): GetDependencySectionsRequestDTO
    {
        return new GetDependencySectionsRequestDTO(
            dependency_slug: RequestValidator::requireValidSlug($request, 'slug', 'slug', 100),
        );
    }
}
