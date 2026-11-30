<?php

declare(strict_types=1);

use App\Interfaces\Controllers\CryptoController;
use App\Interfaces\Controllers\DependencyController;
use App\Interfaces\Controllers\HealthController;
use App\Interfaces\Http\Router;

return static function (
    Router $router,
    HealthController $healthController,
    CryptoController $cryptoController,
    DependencyController $dependencyController,
): void {
    $router->get('/api/v1/health', [$healthController, 'check']);
    $router->get('/api/v1/e2ee/public_key', [$cryptoController, 'publicKey']);
    $router->get('/api/v1/dependencies/{slug}', [$dependencyController, 'showBySlug']);
};
