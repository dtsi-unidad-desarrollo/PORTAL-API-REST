<?php

declare(strict_types=1);

namespace App\Users\Application\UseCases;

use App\Dependencies\Domain\Repositories\DependencyRepositoryInterface;
use App\Shared\Application\Interfaces\PasswordHasherInterface;
use App\Shared\Domain\Exceptions\ConflictException;
use App\Shared\Domain\Exceptions\DomainValidationException;
use App\Users\Application\DTOs\CreateUserRequestDTO;
use App\Users\Application\DTOs\UserResponseDTO;
use App\Users\Domain\Repositories\UserRepositoryInterface;

final readonly class CreateUser
{
    public function __construct(
        private UserRepositoryInterface $userRepository,
        private DependencyRepositoryInterface $dependencyRepository,
        private PasswordHasherInterface $passwordHasher,
    ) {
    }

    public function execute(CreateUserRequestDTO $request): UserResponseDTO
    {
        if ($request->role === 'dependency_admin' && $request->dependency_id === null) {
            throw new DomainValidationException(
                'Validation failed.',
                ['dependency_id' => 'dependency_admin users must be assigned to a dependency_id.'],
            );
        }

        if ($request->dependency_id !== null && $this->dependencyRepository->findById($request->dependency_id) === null) {
            throw new DomainValidationException(
                'Validation failed.',
                ['dependency_id' => 'Referenced dependency_id does not exist.'],
            );
        }

        if ($this->userRepository->findByEmail($request->email) !== null) {
            throw new ConflictException(sprintf('A user with email "%s" already exists.', $request->email));
        }

        $passwordHash = $this->passwordHasher->hash($request->password);

        $created = $this->userRepository->create(
            fullName: $request->full_name,
            email: $request->email,
            passwordHash: $passwordHash,
            role: $request->role,
            dependencyId: $request->dependency_id,
            isActive: $request->is_active,
        );

        return UserResponseDTO::fromEntity($created);
    }
}
