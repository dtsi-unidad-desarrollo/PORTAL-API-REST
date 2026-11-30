<?php

declare(strict_types=1);

namespace App\Shared\Interfaces\Middlewares;

use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Http\Response;

interface MiddlewareInterface
{
    /**
     * @param callable(Request): Response $next
     */
    public function handle(Request $request, callable $next): Response;
}
