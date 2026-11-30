<?php

declare(strict_types=1);

namespace App\Auth\Interfaces\Requests;

use App\Auth\Application\DTOs\LoginRequestDTO;
use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Requests\RequestValidator;

final class LoginRequest
{
    public static function fromHttpRequest(Request $request): LoginRequestDTO
    {
        $body = $request->getParsedBody();

        return new LoginRequestDTO(
            email: RequestValidator::requireEmail($body, 'email'),
            password: RequestValidator::requireNonEmptyString($body, 'password', 200),
        );
    }
}
