<?php

declare(strict_types=1);

namespace App\Shared\Application\Interfaces;

use App\Shared\Application\DTOs\AuthenticatedUserDTO;

interface TokenServiceInterface
{
    public function issueToken(
        string $userId,
        ?string $dependencyId,
        string $fullName,
        string $email,
        string $role,
    ): string;

    public function verifyToken(string $token): AuthenticatedUserDTO;

    public function getTtlSeconds(): int;
}
