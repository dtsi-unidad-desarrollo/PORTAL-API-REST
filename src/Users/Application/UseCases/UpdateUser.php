<?php

declare(strict_types=1);

namespace App\Users\Application\UseCases;

use App\Dependencies\Domain\Repositories\DependencyRepositoryInterface;
use App\Shared\Application\Interfaces\PasswordHasherInterface;
use App\Shared\Domain\Exceptions\ConflictException;
use App\Shared\Domain\Exceptions\DomainValidationException;
use App\Shared\Domain\Exceptions\EntityNotFoundException;
use App\Users\Application\DTOs\UpdateUserRequestDTO;
use App\Users\Application\DTOs\UserResponseDTO;
use App\Users\Domain\Repositories\UserRepositoryInterface;

final readonly class UpdateUser
{
    public function __construct(
        private UserRepositoryInterface $userRepository,
        private DependencyRepositoryInterface $dependencyRepository,
        private PasswordHasherInterface $passwordHasher,
    ) {
    }

    public function execute(UpdateUserRequestDTO $request): UserResponseDTO
    {
        $existing = $this->userRepository->findById($request->id);
        if ($existing === null) {
            throw EntityNotFoundException::forResource('User', $request->id);
        }

        $resultingRole = $request->role ?? $existing->role;
        $resultingDependencyId = $request->update_dependency_id ? $request->dependency_id : $existing->dependencyId;

        if ($resultingRole === 'dependency_admin' && $resultingDependencyId === null) {
            throw new DomainValidationException(
                'Validation failed.',
                ['dependency_id' => 'dependency_admin users must be assigned to a dependency_id.'],
            );
        }

        if (
            $request->update_dependency_id
            && $request->dependency_id !== null
            && $this->dependencyRepository->findById($request->dependency_id) === null
        ) {
            throw new DomainValidationException(
                'Validation failed.',
                ['dependency_id' => 'Referenced dependency_id does not exist.'],
            );
        }

        if ($request->email !== null && $request->email !== $existing->email) {
            $duplicate = $this->userRepository->findByEmail($request->email);
            if ($duplicate !== null && $duplicate->id !== $existing->id) {
                throw new ConflictException(sprintf('A user with email "%s" already exists.', $request->email));
            }
        }

        $passwordHash = $request->password !== null
            ? $this->passwordHasher->hash($request->password)
            : null;

        $updated = $this->userRepository->update(
            id: $request->id,
            fullName: $request->full_name,
            email: $request->email,
            passwordHash: $passwordHash,
            role: $request->role,
            updateDependencyId: $request->update_dependency_id,
            dependencyId: $request->dependency_id,
            isActive: $request->is_active,
        );

        if ($updated === null) {
            throw EntityNotFoundException::forResource('User', $request->id);
        }

        return UserResponseDTO::fromEntity($updated);
    }
}
