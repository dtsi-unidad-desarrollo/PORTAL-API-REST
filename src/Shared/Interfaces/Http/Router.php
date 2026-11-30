<?php

declare(strict_types=1);

namespace App\Shared\Interfaces\Http;

use App\Shared\Interfaces\Middlewares\MiddlewareInterface;
use App\Shared\Interfaces\Presenters\JsonPresenter;

final class Router
{
    /**
     * @var list<array{
     *     method: string,
     *     pattern: string,
     *     regex: string,
     *     handler: callable(Request): Response,
     *     middlewares: list<MiddlewareInterface>
     * }>
     */
    private array $routes = [];

    /**
     * @var list<MiddlewareInterface>
     */
    private array $middlewares = [];

    public function __construct(
        private readonly JsonPresenter $presenter,
    ) {
    }

    public function addMiddleware(MiddlewareInterface $middleware): void
    {
        $this->middlewares[] = $middleware;
    }

    /**
     * @param callable(Request): Response $handler
     * @param list<MiddlewareInterface>   $middlewares
     */
    public function get(string $pattern, callable $handler, array $middlewares = []): void
    {
        $this->addRoute('GET', $pattern, $handler, $middlewares);
    }

    /**
     * @param callable(Request): Response $handler
     * @param list<MiddlewareInterface>   $middlewares
     */
    public function post(string $pattern, callable $handler, array $middlewares = []): void
    {
        $this->addRoute('POST', $pattern, $handler, $middlewares);
    }

    /**
     * @param callable(Request): Response $handler
     * @param list<MiddlewareInterface>   $middlewares
     */
    public function put(string $pattern, callable $handler, array $middlewares = []): void
    {
        $this->addRoute('PUT', $pattern, $handler, $middlewares);
    }

    /**
     * @param callable(Request): Response $handler
     * @param list<MiddlewareInterface>   $middlewares
     */
    public function patch(string $pattern, callable $handler, array $middlewares = []): void
    {
        $this->addRoute('PATCH', $pattern, $handler, $middlewares);
    }

    /**
     * @param callable(Request): Response $handler
     * @param list<MiddlewareInterface>   $middlewares
     */
    public function delete(string $pattern, callable $handler, array $middlewares = []): void
    {
        $this->addRoute('DELETE', $pattern, $handler, $middlewares);
    }

    /**
     * @param callable(Request): Response $handler
     * @param list<MiddlewareInterface>   $middlewares
     */
    public function addRoute(string $method, string $pattern, callable $handler, array $middlewares = []): void
    {
        $normalizedMethod = strtoupper($method);
        $normalizedPattern = '/' . trim($pattern, '/');
        if ($normalizedPattern === '//') {
            $normalizedPattern = '/';
        }

        $regex = $this->compilePattern($normalizedPattern);

        $this->routes[] = [
            'method' => $normalizedMethod,
            'pattern' => $normalizedPattern,
            'regex' => $regex,
            'handler' => $handler,
            'middlewares' => $middlewares,
        ];
    }

    public function dispatch(Request $request): Response
    {
        $coreHandler = function (Request $req): Response {
            $allowedMethods = [];

            foreach ($this->routes as $route) {
                if (preg_match($route['regex'], $req->getPath(), $matches) !== 1) {
                    continue;
                }

                if ($route['method'] === $req->getMethod()) {
                    $params = [];
                    foreach ($matches as $key => $value) {
                        if (is_string($key)) {
                            $params[$key] = urldecode($value);
                        }
                    }

                    $routeRequest = $req->withRouteParams($params);
                    $routePipeline = array_reduce(
                        array_reverse($route['middlewares']),
                        static fn (callable $next, MiddlewareInterface $middleware): callable =>
                            static fn (Request $r): Response => $middleware->handle($r, $next),
                        $route['handler'],
                    );

                    return $routePipeline($routeRequest);
                }

                $allowedMethods[] = $route['method'];
            }

            if ($allowedMethods !== []) {
                $allowedMethods = array_values(array_unique($allowedMethods));

                return $this->presenter->error(
                    message: sprintf('Method %s is not allowed for this endpoint.', $req->getMethod()),
                    statusCode: 405,
                    errors: ['method' => sprintf('Allowed methods: %s', implode(', ', $allowedMethods))],
                    headers: ['Allow' => implode(', ', $allowedMethods)],
                );
            }

            return $this->presenter->error(
                message: 'Requested endpoint was not found.',
                statusCode: 404,
                errors: ['route' => sprintf('No route matches %s %s', $req->getMethod(), $req->getPath())],
            );
        };

        $pipeline = array_reduce(
            array_reverse($this->middlewares),
            static fn (callable $next, MiddlewareInterface $middleware): callable =>
                static fn (Request $req): Response => $middleware->handle($req, $next),
            $coreHandler,
        );

        return $pipeline($request);
    }

    private function compilePattern(string $pattern): string
    {
        $parts = preg_split(
            '/(\{[a-z_][a-z0-9_]*\})/',
            $pattern,
            -1,
            PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY,
        );

        if ($parts === false) {
            return '#^' . preg_quote($pattern, '#') . '$#';
        }

        $compiled = '';
        foreach ($parts as $part) {
            if (str_starts_with($part, '{') && str_ends_with($part, '}')) {
                $paramName = substr($part, 1, -1);
                $compiled .= sprintf('(?P<%s>[^/]+)', $paramName);
            } else {
                $compiled .= preg_quote($part, '#');
            }
        }

        return '#^' . $compiled . '$#';
    }
}
