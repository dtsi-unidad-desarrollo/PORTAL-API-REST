<?php

declare(strict_types=1);

namespace App\Categories\Interfaces\Requests;

use App\Categories\Application\DTOs\CreateCategoryRequestDTO;
use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Requests\RequestValidator;

final class CreateCategoryRequest
{
    public static function fromHttpRequest(Request $request): CreateCategoryRequestDTO
    {
        $body = $request->getParsedBody();

        return new CreateCategoryRequestDTO(
            name: RequestValidator::requireNonEmptyString($body, 'name', 120),
            slug: RequestValidator::requireBodySlug($body, 'slug', 120),
        );
    }
}
