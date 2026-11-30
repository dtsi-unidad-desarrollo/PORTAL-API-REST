<?php

declare(strict_types=1);

use App\Shared\Interfaces\Http\Router;
use App\Shared\Interfaces\Middlewares\MiddlewareInterface;
use App\Users\Interfaces\Controllers\UserController;

return static function (
    Router $router,
    UserController $controller,
    MiddlewareInterface $authMiddleware,
    MiddlewareInterface $superAdminMiddleware,
): void {
    $protected = [$authMiddleware, $superAdminMiddleware];

    $router->get('/api/v1/users', [$controller, 'index'], $protected);
    $router->get('/api/v1/users/{id}', [$controller, 'show'], $protected);
    $router->post('/api/v1/users', [$controller, 'store'], $protected);
    $router->patch('/api/v1/users/{id}', [$controller, 'update'], $protected);
    $router->delete('/api/v1/users/{id}', [$controller, 'destroy'], $protected);
};
