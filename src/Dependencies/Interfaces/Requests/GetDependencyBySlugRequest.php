<?php

declare(strict_types=1);

namespace App\Dependencies\Interfaces\Requests;

use App\Dependencies\Application\DTOs\GetDependencyBySlugRequestDTO;
use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Requests\RequestValidator;

final class GetDependencyBySlugRequest
{
    public static function fromHttpRequest(Request $request): GetDependencyBySlugRequestDTO
    {
        return new GetDependencyBySlugRequestDTO(
            slug: RequestValidator::requireValidSlug($request, 'slug', 'slug', 100),
        );
    }
}
