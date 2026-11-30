<?php

declare(strict_types=1);

use App\Categories\Interfaces\Controllers\CategoryController;
use App\Shared\Interfaces\Http\Router;
use App\Shared\Interfaces\Middlewares\MiddlewareInterface;

return static function (
    Router $router,
    CategoryController $controller,
    MiddlewareInterface $authMiddleware,
    MiddlewareInterface $superAdminMiddleware,
): void {
    $router->get('/api/v1/categories', [$controller, 'index']);

    $protected = [$authMiddleware, $superAdminMiddleware];
    $router->post('/api/v1/categories', [$controller, 'store'], $protected);
    $router->patch('/api/v1/categories/{slug}', [$controller, 'update'], $protected);
    $router->delete('/api/v1/categories/{slug}', [$controller, 'destroy'], $protected);
};
