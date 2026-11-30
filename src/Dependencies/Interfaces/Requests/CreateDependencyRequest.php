<?php

declare(strict_types=1);

namespace App\Dependencies\Interfaces\Requests;

use App\Dependencies\Application\DTOs\CreateDependencyRequestDTO;
use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Requests\RequestValidator;

final class CreateDependencyRequest
{
    public static function fromHttpRequest(Request $request): CreateDependencyRequestDTO
    {
        $body = $request->getParsedBody();

        return new CreateDependencyRequestDTO(
            slug: RequestValidator::requireBodySlug($body, 'slug', 100),
            name: RequestValidator::requireNonEmptyString($body, 'name', 255),
            acronym: RequestValidator::optionalString($body, 'acronym', 50),
            description: RequestValidator::optionalString($body, 'description', 10000),
            is_main: RequestValidator::requireBool($body, 'is_main', false),
            is_active: RequestValidator::requireBool($body, 'is_active', true),
            theme: RequestValidator::optionalJsonObject($body, 'theme') ?? [],
            contact_info: RequestValidator::optionalJsonObject($body, 'contact_info') ?? [],
        );
    }
}
