<?php

declare(strict_types=1);

namespace App\Dependencies\Interfaces\Requests;

use App\Dependencies\Application\DTOs\ListDependenciesRequestDTO;
use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Requests\RequestValidator;

final class ListDependenciesRequest
{
    public static function fromHttpRequest(Request $request): ListDependenciesRequestDTO
    {
        return new ListDependenciesRequestDTO(
            is_main: RequestValidator::optionalBool($request->getQueryParam('is_main'), 'is_main'),
        );
    }
}
