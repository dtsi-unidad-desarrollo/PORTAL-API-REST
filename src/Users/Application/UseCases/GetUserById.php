<?php

declare(strict_types=1);

namespace App\Users\Application\UseCases;

use App\Shared\Domain\Exceptions\EntityNotFoundException;
use App\Users\Application\DTOs\UserResponseDTO;
use App\Users\Domain\Repositories\UserRepositoryInterface;

final readonly class GetUserById
{
    public function __construct(
        private UserRepositoryInterface $userRepository,
    ) {
    }

    public function execute(string $userId): UserResponseDTO
    {
        $user = $this->userRepository->findById($userId);
        if ($user === null) {
            throw EntityNotFoundException::forResource('User', $userId);
        }

        return UserResponseDTO::fromEntity($user);
    }
}
