<?php

declare(strict_types=1);

namespace App\Users\Application\UseCases;

use App\Shared\Application\DTOs\AuthenticatedUserDTO;
use App\Shared\Domain\Exceptions\EntityNotFoundException;
use App\Shared\Domain\Exceptions\ForbiddenException;
use App\Users\Domain\Repositories\UserRepositoryInterface;

final readonly class DeleteUser
{
    public function __construct(
        private UserRepositoryInterface $userRepository,
    ) {
    }

    public function execute(string $targetUserId, AuthenticatedUserDTO $actor): void
    {
        if ($actor->user_id === $targetUserId) {
            throw new ForbiddenException('You cannot delete your own active administrative account.');
        }

        $deleted = $this->userRepository->delete($targetUserId);
        if (!$deleted) {
            throw EntityNotFoundException::forResource('User', $targetUserId);
        }
    }
}
