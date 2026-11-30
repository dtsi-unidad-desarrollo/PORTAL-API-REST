<?php

declare(strict_types=1);

use App\Application\UseCases\GetDependencyBySlug;
use App\Infrastructure\Config\EnvLoader;
use App\Infrastructure\Persistence\PostgresConnection;
use App\Infrastructure\Repositories\PostgresDependencyRepository;
use App\Infrastructure\Security\SodiumCryptoService;
use App\Interfaces\Controllers\CryptoController;
use App\Interfaces\Controllers\DependencyController;
use App\Interfaces\Controllers\HealthController;
use App\Interfaces\Http\Router;
use App\Interfaces\Middlewares\CorsMiddleware;
use App\Interfaces\Middlewares\E2eePayloadMiddleware;
use App\Interfaces\Middlewares\ExceptionHandlerMiddleware;
use App\Interfaces\Presenters\JsonPresenter;

$rootDir = dirname(__DIR__);
$autoloadPath = $rootDir . '/vendor/autoload.php';

if (!is_file($autoloadPath)) {
    throw new RuntimeException('Composer autoloader not found. Run "composer dump-autoload" inside the PHP container.');
}

require_once $autoloadPath;

EnvLoader::load($rootDir . '/.env');

date_default_timezone_set(EnvLoader::get('APP_TIMEZONE', 'America/Caracas') ?? 'America/Caracas');

$appName = EnvLoader::get('APP_NAME', 'unellez_portal_api') ?? 'unellez_portal_api';
$appEnv = EnvLoader::get('APP_ENV', 'local') ?? 'local';
$appDebug = EnvLoader::getBool('APP_DEBUG', false);

$postgresConnection = new PostgresConnection(
    host: EnvLoader::get('DB_HOST', 'db') ?? 'db',
    port: EnvLoader::getInt('DB_PORT', 5432),
    database: EnvLoader::get('DB_DATABASE', 'unellez_portal') ?? 'unellez_portal',
    username: EnvLoader::get('DB_USERNAME', 'unellez_api') ?? 'unellez_api',
    password: EnvLoader::get('DB_PASSWORD', '') ?? '',
);

$cryptoService = new SodiumCryptoService(
    enabled: EnvLoader::getBool('E2EE_ENABLED', true),
    required: EnvLoader::getBool('E2EE_REQUIRED', false),
    serverPublicKeyBase64: EnvLoader::get('E2EE_PUBLIC_KEY', '') ?? '',
    serverSecretKeyBase64: EnvLoader::get('E2EE_SECRET_KEY', '') ?? '',
);

$presenter = new JsonPresenter();

// Repositories
$dependencyRepository = new PostgresDependencyRepository($postgresConnection);

// Use Cases
$getDependencyBySlug = new GetDependencyBySlug($dependencyRepository);

// Controllers
$healthController = new HealthController(
    connection: $postgresConnection,
    cryptoService: $cryptoService,
    presenter: $presenter,
    appName: $appName,
    appEnvironment: $appEnv,
);
$cryptoController = new CryptoController($cryptoService, $presenter);
$dependencyController = new DependencyController($getDependencyBySlug, $presenter);

// Router & Middleware Pipeline
$router = new Router($presenter);
$router->addMiddleware(new CorsMiddleware(EnvLoader::get('CORS_ALLOWED_ORIGINS', '*') ?? '*'));
$router->addMiddleware(new E2eePayloadMiddleware($cryptoService, $presenter));
$router->addMiddleware(new ExceptionHandlerMiddleware($presenter, $appDebug));

$registerRoutes = require $rootDir . '/routes/api.php';
$registerRoutes($router, $healthController, $cryptoController, $dependencyController);

return [
    'router' => $router,
    'presenter' => $presenter,
    'debug' => $appDebug,
];
