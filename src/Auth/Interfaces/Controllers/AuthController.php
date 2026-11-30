<?php

declare(strict_types=1);

namespace App\Auth\Interfaces\Controllers;

use App\Auth\Application\UseCases\AuthenticateUser;
use App\Auth\Application\UseCases\GetAuthenticatedProfile;
use App\Auth\Interfaces\Requests\LoginRequest;
use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Http\Response;
use App\Shared\Interfaces\Presenters\JsonPresenter;
use App\Shared\Interfaces\Requests\RequestValidator;

final readonly class AuthController
{
    public function __construct(
        private AuthenticateUser $authenticateUser,
        private GetAuthenticatedProfile $getAuthenticatedProfile,
        private JsonPresenter $presenter,
    ) {
    }

    public function login(Request $request): Response
    {
        $requestDto = LoginRequest::fromHttpRequest($request);
        $loginDto = $this->authenticateUser->execute($requestDto);

        return $this->presenter->success(
            data: $loginDto->toArray(),
            message: 'Authentication successful.',
            statusCode: 200,
            meta: ['resource' => 'auth'],
        );
    }

    public function me(Request $request): Response
    {
        $principal = RequestValidator::requireAuthUser($request);
        $profileDto = $this->getAuthenticatedProfile->execute($principal);

        return $this->presenter->success(
            data: $profileDto->toArray(),
            message: 'Authenticated user profile retrieved successfully.',
            statusCode: 200,
            meta: ['resource' => 'auth'],
        );
    }
}
