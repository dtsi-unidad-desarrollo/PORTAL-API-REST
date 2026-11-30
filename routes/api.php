<?php

declare(strict_types=1);

use App\Auth\Interfaces\Controllers\AuthController;
use App\Categories\Interfaces\Controllers\CategoryController;
use App\Dependencies\Interfaces\Controllers\DependencyController;
use App\Downloads\Interfaces\Controllers\DownloadController;
use App\News\Interfaces\Controllers\NewsController;
use App\Sections\Interfaces\Controllers\SectionController;
use App\Shared\Interfaces\Controllers\CryptoController;
use App\Shared\Interfaces\Controllers\HealthController;
use App\Shared\Interfaces\Http\Router;
use App\Shared\Interfaces\Middlewares\MiddlewareInterface;
use App\TeamMembers\Interfaces\Controllers\TeamMemberController;
use App\Users\Interfaces\Controllers\UserController;

return static function (
    Router $router,
    array $controllers,
    array $middlewares,
): void {
    $srcDir = dirname(__DIR__) . '/src';

    /** @var HealthController $healthController */
    $healthController = $controllers['health'];
    /** @var CryptoController $cryptoController */
    $cryptoController = $controllers['crypto'];
    /** @var MiddlewareInterface $authMiddleware */
    $authMiddleware = $middlewares['auth'];
    /** @var MiddlewareInterface $superAdminMiddleware */
    $superAdminMiddleware = $middlewares['super_admin'];
    /** @var MiddlewareInterface $adminRolesMiddleware */
    $adminRolesMiddleware = $middlewares['admin_roles'];

    $router->get('/api/v1/health', [$healthController, 'check']);
    $router->get('/api/v1/e2ee/public_key', [$cryptoController, 'publicKey']);

    /** @var callable(Router, AuthController, MiddlewareInterface): void $registerAuth */
    $registerAuth = require $srcDir . '/Auth/Interfaces/routes.php';
    $registerAuth($router, $controllers['auth'], $authMiddleware);

    /** @var callable(Router, UserController, MiddlewareInterface, MiddlewareInterface): void $registerUsers */
    $registerUsers = require $srcDir . '/Users/Interfaces/routes.php';
    $registerUsers($router, $controllers['users'], $authMiddleware, $superAdminMiddleware);

    /** @var callable(Router, DependencyController, MiddlewareInterface, MiddlewareInterface, MiddlewareInterface): void $registerDependencies */
    $registerDependencies = require $srcDir . '/Dependencies/Interfaces/routes.php';
    $registerDependencies($router, $controllers['dependencies'], $authMiddleware, $superAdminMiddleware, $adminRolesMiddleware);

    /** @var callable(Router, SectionController, MiddlewareInterface): void $registerSections */
    $registerSections = require $srcDir . '/Sections/Interfaces/routes.php';
    $registerSections($router, $controllers['sections'], $authMiddleware);

    /** @var callable(Router, TeamMemberController, MiddlewareInterface): void $registerTeamMembers */
    $registerTeamMembers = require $srcDir . '/TeamMembers/Interfaces/routes.php';
    $registerTeamMembers($router, $controllers['team_members'], $authMiddleware);

    /** @var callable(Router, DownloadController, MiddlewareInterface): void $registerDownloads */
    $registerDownloads = require $srcDir . '/Downloads/Interfaces/routes.php';
    $registerDownloads($router, $controllers['downloads'], $authMiddleware);

    /** @var callable(Router, CategoryController, MiddlewareInterface, MiddlewareInterface): void $registerCategories */
    $registerCategories = require $srcDir . '/Categories/Interfaces/routes.php';
    $registerCategories($router, $controllers['categories'], $authMiddleware, $superAdminMiddleware);

    /** @var callable(Router, NewsController, MiddlewareInterface): void $registerNews */
    $registerNews = require $srcDir . '/News/Interfaces/routes.php';
    $registerNews($router, $controllers['news'], $authMiddleware);
};
