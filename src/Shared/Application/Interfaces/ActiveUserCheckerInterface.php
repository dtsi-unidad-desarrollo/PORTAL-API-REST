<?php

declare(strict_types=1);

namespace App\Shared\Application\Interfaces;

use App\Shared\Application\DTOs\AuthenticatedUserDTO;

interface ActiveUserCheckerInterface
{
    public function findActivePrincipalById(string $userId): ?AuthenticatedUserDTO;
}
