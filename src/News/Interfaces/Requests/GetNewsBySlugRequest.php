<?php

declare(strict_types=1);

namespace App\News\Interfaces\Requests;

use App\News\Application\DTOs\GetNewsBySlugRequestDTO;
use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Requests\RequestValidator;

final class GetNewsBySlugRequest
{
    public static function fromHttpRequest(Request $request): GetNewsBySlugRequestDTO
    {
        return new GetNewsBySlugRequestDTO(
            slug: RequestValidator::requireValidSlug($request, 'slug', 'slug', 180),
        );
    }
}
