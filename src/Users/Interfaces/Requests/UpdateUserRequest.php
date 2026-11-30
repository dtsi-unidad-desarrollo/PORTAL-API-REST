<?php

declare(strict_types=1);

namespace App\Users\Interfaces\Requests;

use App\Shared\Domain\Exceptions\DomainValidationException;
use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Requests\RequestValidator;
use App\Users\Application\DTOs\UpdateUserRequestDTO;
use App\Users\Domain\Entities\User;

final class UpdateUserRequest
{
    public static function fromHttpRequest(Request $request): UpdateUserRequestDTO
    {
        $id = RequestValidator::requireUuidParam($request, 'id', 'id');
        $body = $request->getParsedBody();

        $fullName = array_key_exists('full_name', $body)
            ? RequestValidator::requireNonEmptyString($body, 'full_name', 255)
            : null;

        $email = array_key_exists('email', $body)
            ? RequestValidator::requireEmail($body, 'email')
            : null;

        $password = null;
        if (array_key_exists('password', $body) && $body['password'] !== null) {
            $password = RequestValidator::requireNonEmptyString($body, 'password', 200);
            if (mb_strlen($password) < 10) {
                throw new DomainValidationException(
                    'Validation failed.',
                    ['password' => 'Password must be at least 10 characters long.'],
                );
            }
        }

        $role = array_key_exists('role', $body)
            ? RequestValidator::requireEnum($body, 'role', User::VALID_ROLES)
            : null;

        $updateDependencyId = array_key_exists('dependency_id', $body);
        $dependencyId = $updateDependencyId
            ? RequestValidator::optionalUuid($body['dependency_id'], 'dependency_id')
            : null;

        $isActive = array_key_exists('is_active', $body)
            ? RequestValidator::requireBool($body, 'is_active')
            : null;

        if (
            $fullName === null
            && $email === null
            && $password === null
            && $role === null
            && !$updateDependencyId
            && $isActive === null
        ) {
            throw new DomainValidationException(
                'Validation failed.',
                ['payload' => 'At least one updatable field must be provided.'],
            );
        }

        return new UpdateUserRequestDTO(
            id: $id,
            full_name: $fullName,
            email: $email,
            password: $password,
            role: $role,
            update_dependency_id: $updateDependencyId,
            dependency_id: $dependencyId,
            is_active: $isActive,
        );
    }
}
