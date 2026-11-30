<?php

declare(strict_types=1);

namespace App\Auth\Application\UseCases;

use App\Auth\Application\DTOs\LoginRequestDTO;
use App\Auth\Application\DTOs\LoginResponseDTO;
use App\Shared\Application\Interfaces\PasswordHasherInterface;
use App\Shared\Application\Interfaces\TokenServiceInterface;
use App\Shared\Domain\Exceptions\UnauthorizedException;
use App\Users\Application\DTOs\UserResponseDTO;
use App\Users\Domain\Repositories\UserRepositoryInterface;

final readonly class AuthenticateUser
{
    public function __construct(
        private UserRepositoryInterface $userRepository,
        private PasswordHasherInterface $passwordHasher,
        private TokenServiceInterface $tokenService,
    ) {
    }

    public function execute(LoginRequestDTO $request): LoginResponseDTO
    {
        $user = $this->userRepository->findByEmail($request->email);

        if ($user === null || !$user->isActive) {
            throw new UnauthorizedException('Invalid credentials or inactive account.');
        }

        if (!$this->passwordHasher->verify($request->password, $user->passwordHash)) {
            throw new UnauthorizedException('Invalid credentials or inactive account.');
        }

        if ($this->passwordHasher->needsRehash($user->passwordHash)) {
            $this->userRepository->updatePasswordHash(
                $user->id,
                $this->passwordHasher->hash($request->password),
            );
        }

        $this->userRepository->updateLastLoginAt($user->id);
        $refreshedUser = $this->userRepository->findById($user->id) ?? $user;

        $token = $this->tokenService->issueToken(
            userId: $refreshedUser->id,
            dependencyId: $refreshedUser->dependencyId,
            fullName: $refreshedUser->fullName,
            email: $refreshedUser->email,
            role: $refreshedUser->role,
        );

        return new LoginResponseDTO(
            access_token: $token,
            token_type: 'bearer',
            expires_in: $this->tokenService->getTtlSeconds(),
            user: UserResponseDTO::fromEntity($refreshedUser),
        );
    }
}
