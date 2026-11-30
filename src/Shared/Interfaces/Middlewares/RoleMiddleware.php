<?php

declare(strict_types=1);

namespace App\Shared\Interfaces\Middlewares;

use App\Shared\Application\DTOs\AuthenticatedUserDTO;
use App\Shared\Domain\Exceptions\ForbiddenException;
use App\Shared\Domain\Exceptions\UnauthorizedException;
use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Http\Response;
use Override;

final class RoleMiddleware implements MiddlewareInterface
{
    /**
     * @param list<string> $allowedRoles
     */
    public function __construct(
        private readonly array $allowedRoles,
    ) {
    }

    #[Override]
    public function handle(Request $request, callable $next): Response
    {
        $authUser = $request->getAttribute('auth_user');
        if (!$authUser instanceof AuthenticatedUserDTO) {
            throw new UnauthorizedException('Authentication is required.');
        }

        if (!in_array($authUser->role, $this->allowedRoles, true)) {
            throw new ForbiddenException('Insufficient permissions for the requested resource.');
        }

        return $next($request);
    }
}
