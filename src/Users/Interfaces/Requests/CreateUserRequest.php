<?php

declare(strict_types=1);

namespace App\Users\Interfaces\Requests;

use App\Shared\Domain\Exceptions\DomainValidationException;
use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Requests\RequestValidator;
use App\Users\Application\DTOs\CreateUserRequestDTO;
use App\Users\Domain\Entities\User;

final class CreateUserRequest
{
    public static function fromHttpRequest(Request $request): CreateUserRequestDTO
    {
        $body = $request->getParsedBody();

        $fullName = RequestValidator::requireNonEmptyString($body, 'full_name', 255);
        $email = RequestValidator::requireEmail($body, 'email');
        $password = RequestValidator::requireNonEmptyString($body, 'password', 200);

        if (mb_strlen($password) < 10) {
            throw new DomainValidationException(
                'Validation failed.',
                ['password' => 'Password must be at least 10 characters long.'],
            );
        }

        $role = RequestValidator::requireEnum($body, 'role', User::VALID_ROLES, 'editor');
        $dependencyId = RequestValidator::optionalUuid($body['dependency_id'] ?? null, 'dependency_id');
        $isActive = RequestValidator::requireBool($body, 'is_active', true);

        return new CreateUserRequestDTO(
            dependency_id: $dependencyId,
            full_name: $fullName,
            email: $email,
            password: $password,
            role: $role,
            is_active: $isActive,
        );
    }
}
