<?php

declare(strict_types=1);

namespace App\Shared\Interfaces\Middlewares;

use App\Shared\Application\Interfaces\ActiveUserCheckerInterface;
use App\Shared\Application\Interfaces\TokenServiceInterface;
use App\Shared\Domain\Exceptions\UnauthorizedException;
use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Http\Response;
use Override;

final class AuthMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly TokenServiceInterface $tokenService,
        private readonly ActiveUserCheckerInterface $activeUserChecker,
    ) {
    }

    #[Override]
    public function handle(Request $request, callable $next): Response
    {
        $authHeader = trim((string) ($request->getHeader('Authorization') ?? ''));

        if ($authHeader === '' || !preg_match('/^Bearer\s+(.+)$/i', $authHeader, $matches)) {
            throw new UnauthorizedException('Missing or invalid Authorization Bearer header.');
        }

        $tokenPayload = $this->tokenService->verifyToken($matches[1]);
        $activePrincipal = $this->activeUserChecker->findActivePrincipalById($tokenPayload->user_id);

        if ($activePrincipal === null) {
            throw new UnauthorizedException('Authenticated user account is inactive or no longer exists.');
        }

        return $next($request->withAttribute('auth_user', $activePrincipal));
    }
}
