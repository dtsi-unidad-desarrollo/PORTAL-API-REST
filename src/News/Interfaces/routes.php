<?php

declare(strict_types=1);

use App\News\Interfaces\Controllers\NewsController;
use App\Shared\Interfaces\Http\Router;
use App\Shared\Interfaces\Middlewares\MiddlewareInterface;

return static function (
    Router $router,
    NewsController $controller,
    MiddlewareInterface $authMiddleware,
): void {
    $router->get('/api/v1/news', [$controller, 'index']);
    $router->get('/api/v1/news/{slug}', [$controller, 'showBySlug']);

    $router->post('/api/v1/news', [$controller, 'store'], [$authMiddleware]);
    $router->patch('/api/v1/news/{slug}', [$controller, 'update'], [$authMiddleware]);
    $router->delete('/api/v1/news/{slug}', [$controller, 'destroy'], [$authMiddleware]);
};
