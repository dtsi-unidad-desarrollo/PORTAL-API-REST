<?php

declare(strict_types=1);

use App\Sections\Interfaces\Controllers\SectionController;
use App\Shared\Interfaces\Http\Router;
use App\Shared\Interfaces\Middlewares\MiddlewareInterface;

return static function (
    Router $router,
    SectionController $controller,
    MiddlewareInterface $authMiddleware,
): void {
    $router->get('/api/v1/dependencies/{slug}/sections', [$controller, 'listByDependency']);

    $router->post('/api/v1/dependencies/{slug}/sections', [$controller, 'store'], [$authMiddleware]);
    $router->put('/api/v1/dependencies/{slug}/sections/{section_slug}', [$controller, 'update'], [$authMiddleware]);
    $router->patch('/api/v1/dependencies/{slug}/sections/{section_slug}', [$controller, 'update'], [$authMiddleware]);
    $router->delete('/api/v1/dependencies/{slug}/sections/{section_slug}', [$controller, 'destroy'], [$authMiddleware]);
};
