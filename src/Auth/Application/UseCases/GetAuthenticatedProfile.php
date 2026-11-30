<?php

declare(strict_types=1);

namespace App\Auth\Application\UseCases;

use App\Shared\Application\DTOs\AuthenticatedUserDTO;
use App\Shared\Domain\Exceptions\UnauthorizedException;
use App\Users\Application\DTOs\UserResponseDTO;
use App\Users\Domain\Repositories\UserRepositoryInterface;

final readonly class GetAuthenticatedProfile
{
    public function __construct(
        private UserRepositoryInterface $userRepository,
    ) {
    }

    public function execute(AuthenticatedUserDTO $principal): UserResponseDTO
    {
        $user = $this->userRepository->findById($principal->user_id);
        if ($user === null || !$user->isActive) {
            throw new UnauthorizedException('Authenticated user account is inactive or no longer exists.');
        }

        return UserResponseDTO::fromEntity($user);
    }
}
