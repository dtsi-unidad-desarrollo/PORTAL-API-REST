<?php

declare(strict_types=1);

use App\Dependencies\Interfaces\Controllers\DependencyController;
use App\Shared\Interfaces\Http\Router;
use App\Shared\Interfaces\Middlewares\MiddlewareInterface;

return static function (
    Router $router,
    DependencyController $controller,
    MiddlewareInterface $authMiddleware,
    MiddlewareInterface $superAdminMiddleware,
    MiddlewareInterface $adminRolesMiddleware,
): void {
    $router->get('/api/v1/dependencies', [$controller, 'index']);
    $router->get('/api/v1/dependencies/{slug}', [$controller, 'showBySlug']);

    $router->post('/api/v1/dependencies', [$controller, 'store'], [$authMiddleware, $superAdminMiddleware]);
    $router->put('/api/v1/dependencies/{slug}', [$controller, 'update'], [$authMiddleware, $adminRolesMiddleware]);
    $router->patch('/api/v1/dependencies/{slug}', [$controller, 'update'], [$authMiddleware, $adminRolesMiddleware]);
    $router->delete('/api/v1/dependencies/{slug}', [$controller, 'destroy'], [$authMiddleware, $superAdminMiddleware]);
};
