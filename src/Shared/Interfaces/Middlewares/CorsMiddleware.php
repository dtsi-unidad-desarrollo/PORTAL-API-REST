<?php

declare(strict_types=1);

namespace App\Shared\Interfaces\Middlewares;

use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Http\Response;
use Override;

final class CorsMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly string $allowedOrigins = '*',
    ) {
    }

    #[Override]
    public function handle(Request $request, callable $next): Response
    {
        if ($request->getMethod() === 'OPTIONS') {
            $response = new Response(statusCode: 204);

            return $this->appendCorsHeaders($response);
        }

        $response = $next($request);

        return $this->appendCorsHeaders($response);
    }

    private function appendCorsHeaders(Response $response): Response
    {
        return $response
            ->withHeader('Access-Control-Allow-Origin', $this->allowedOrigins)
            ->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS')
            ->withHeader(
                'Access-Control-Allow-Headers',
                'Content-Type, Authorization, X-Client-Public-Key, X-E2EE-Encrypted',
            )
            ->withHeader(
                'Access-Control-Expose-Headers',
                'X-E2EE-Mode, X-E2EE-Algorithm',
            );
    }
}
