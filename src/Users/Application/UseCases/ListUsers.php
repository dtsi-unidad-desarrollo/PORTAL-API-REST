<?php

declare(strict_types=1);

namespace App\Users\Application\UseCases;

use App\Users\Application\DTOs\UserResponseDTO;
use App\Users\Domain\Entities\User;
use App\Users\Domain\Repositories\UserRepositoryInterface;

final readonly class ListUsers
{
    public function __construct(
        private UserRepositoryInterface $userRepository,
    ) {
    }

    /**
     * @return list<UserResponseDTO>
     */
    public function execute(): array
    {
        $users = $this->userRepository->findAll();

        return array_map(
            static fn (User $user): UserResponseDTO => UserResponseDTO::fromEntity($user),
            $users,
        );
    }
}
