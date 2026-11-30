<?php

declare(strict_types=1);

use App\Downloads\Interfaces\Controllers\DownloadController;
use App\Shared\Interfaces\Http\Router;
use App\Shared\Interfaces\Middlewares\MiddlewareInterface;

return static function (
    Router $router,
    DownloadController $controller,
    MiddlewareInterface $authMiddleware,
): void {
    $router->get('/api/v1/dependencies/{slug}/downloads', [$controller, 'listByDependency']);

    $router->post('/api/v1/dependencies/{slug}/downloads', [$controller, 'store'], [$authMiddleware]);
    $router->patch('/api/v1/dependencies/{slug}/downloads/{id}', [$controller, 'update'], [$authMiddleware]);
    $router->delete('/api/v1/dependencies/{slug}/downloads/{id}', [$controller, 'destroy'], [$authMiddleware]);
};
