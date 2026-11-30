<?php

declare(strict_types=1);

use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Http\Router;
use App\Shared\Interfaces\Presenters\JsonPresenter;

try {
    /** @var array{router: Router, presenter: JsonPresenter, debug: bool} $container */
    $container = require dirname(__DIR__) . '/config/bootstrap.php';

    $request = Request::fromGlobals();
    $response = $container['router']->dispatch($request);
    $response->send();
} catch (InvalidArgumentException $exception) {
    $presenter = $container['presenter'] ?? new JsonPresenter();
    $presenter->error(
        message: $exception->getMessage(),
        statusCode: 400,
        errors: ['request' => $exception->getMessage()],
    )->send();
} catch (Throwable $exception) {
    error_log(sprintf(
        '[Bootstrap] [%s] %s in %s:%d',
        $exception::class,
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine(),
    ));

    $debug = is_array($container ?? null) && ($container['debug'] ?? false) === true;

    if (class_exists(JsonPresenter::class)) {
        $presenter = $container['presenter'] ?? new JsonPresenter();
        $presenter->error(
            message: 'Internal server error.',
            statusCode: 500,
            errors: $debug
                ? ['exception' => $exception::class, 'detail' => $exception->getMessage()]
                : ['server' => 'An unexpected internal error occurred.'],
        )->send();
        exit;
    }

    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'status' => 'error',
        'message' => 'Application bootstrap failed.',
        'data' => null,
        'meta' => new stdClass(),
        'errors' => ['server' => $debug ? $exception->getMessage() : 'Bootstrap error.'],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
