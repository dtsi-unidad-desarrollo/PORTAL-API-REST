<?php

declare(strict_types=1);

use App\Shared\Interfaces\Http\Router;
use App\Shared\Interfaces\Middlewares\MiddlewareInterface;
use App\TeamMembers\Interfaces\Controllers\TeamMemberController;

return static function (
    Router $router,
    TeamMemberController $controller,
    MiddlewareInterface $authMiddleware,
): void {
    $router->get('/api/v1/dependencies/{slug}/team_members', [$controller, 'listByDependency']);

    $router->post('/api/v1/dependencies/{slug}/team_members', [$controller, 'store'], [$authMiddleware]);
    $router->patch('/api/v1/dependencies/{slug}/team_members/{id}', [$controller, 'update'], [$authMiddleware]);
    $router->delete('/api/v1/dependencies/{slug}/team_members/{id}', [$controller, 'destroy'], [$authMiddleware]);
};
