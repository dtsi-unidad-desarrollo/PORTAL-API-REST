<?php

declare(strict_types=1);

use App\Auth\Interfaces\Controllers\AuthController;
use App\Shared\Interfaces\Http\Router;
use App\Shared\Interfaces\Middlewares\MiddlewareInterface;

return static function (
    Router $router,
    AuthController $controller,
    MiddlewareInterface $authMiddleware,
): void {
    $router->post('/api/v1/auth/login', [$controller, 'login']);
    $router->get('/api/v1/auth/me', [$controller, 'me'], [$authMiddleware]);
};
