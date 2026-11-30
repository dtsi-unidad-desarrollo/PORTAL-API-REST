<?php

declare(strict_types=1);

namespace App\Interfaces\Middlewares;

use App\Interfaces\Http\Request;
use App\Interfaces\Http\Response;

interface MiddlewareInterface
{
    /**
     * @param callable(Request): Response $next
     */
    public function handle(Request $request, callable $next): Response;
}
