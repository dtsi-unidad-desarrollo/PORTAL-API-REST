<?php

declare(strict_types=1);

namespace App\Shared\Interfaces\Http;

use InvalidArgumentException;
use JsonException;

final class Request
{
    /**
     * @param array<string, mixed>  $queryParams
     * @param array<string, string> $headers
     * @param array<string, mixed>  $parsedBody
     * @param array<string, string> $routeParams
     * @param array<string, mixed>  $attributes
     */
    public function __construct(
        private readonly string $method,
        private readonly string $path,
        private readonly array $queryParams,
        private readonly array $headers,
        private readonly string $rawBody,
        private readonly array $parsedBody,
        private readonly array $routeParams = [],
        private readonly array $attributes = [],
    ) {
    }

    public static function fromGlobals(): self
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $rawPath = parse_url($requestUri, PHP_URL_PATH);
        $path = self::normalizePath(is_string($rawPath) ? $rawPath : '/');

        $headers = self::extractHeaders($_SERVER);
        $rawBody = file_get_contents('php://input');
        $bodyContent = $rawBody === false ? '' : $rawBody;

        $parsedBody = self::parseJsonBody($bodyContent, $headers['content-type'] ?? '');

        /** @var array<string, mixed> $queryParams */
        $queryParams = $_GET;

        return new self(
            method: $method,
            path: $path,
            queryParams: $queryParams,
            headers: $headers,
            rawBody: $bodyContent,
            parsedBody: $parsedBody,
        );
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    /**
     * @return array<string, mixed>
     */
    public function getQueryParams(): array
    {
        return $this->queryParams;
    }

    public function getQueryParam(string $key, mixed $default = null): mixed
    {
        return $this->queryParams[$key] ?? $default;
    }

    public function getHeader(string $name, ?string $default = null): ?string
    {
        $normalized = strtolower($name);

        return $this->headers[$normalized] ?? $default;
    }

    /**
     * @return array<string, string>
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    public function getRawBody(): string
    {
        return $this->rawBody;
    }

    /**
     * @return array<string, mixed>
     */
    public function getParsedBody(): array
    {
        return $this->parsedBody;
    }

    public function getRouteParam(string $name, ?string $default = null): ?string
    {
        return $this->routeParams[$name] ?? $default;
    }

    public function getAttribute(string $name, mixed $default = null): mixed
    {
        return $this->attributes[$name] ?? $default;
    }

    /**
     * @param array<string, string> $routeParams
     */
    public function withRouteParams(array $routeParams): self
    {
        return new self(
            method: $this->method,
            path: $this->path,
            queryParams: $this->queryParams,
            headers: $this->headers,
            rawBody: $this->rawBody,
            parsedBody: $this->parsedBody,
            routeParams: $routeParams,
            attributes: $this->attributes,
        );
    }

    /**
     * @param array<string, mixed> $parsedBody
     */
    public function withParsedBody(array $parsedBody): self
    {
        return new self(
            method: $this->method,
            path: $this->path,
            queryParams: $this->queryParams,
            headers: $this->headers,
            rawBody: $this->rawBody,
            parsedBody: $parsedBody,
            routeParams: $this->routeParams,
            attributes: $this->attributes,
        );
    }

    public function withAttribute(string $name, mixed $value): self
    {
        $attributes = $this->attributes;
        $attributes[$name] = $value;

        return new self(
            method: $this->method,
            path: $this->path,
            queryParams: $this->queryParams,
            headers: $this->headers,
            rawBody: $this->rawBody,
            parsedBody: $this->parsedBody,
            routeParams: $this->routeParams,
            attributes: $attributes,
        );
    }

    private static function normalizePath(string $path): string
    {
        $trimmed = '/' . trim($path, '/');

        return $trimmed === '//' ? '/' : $trimmed;
    }

    /**
     * @param array<string, mixed> $server
     * @return array<string, string>
     */
    private static function extractHeaders(array $server): array
    {
        $headers = [];

        foreach ($server as $key => $value) {
            if (!is_string($value)) {
                continue;
            }

            if (str_starts_with($key, 'HTTP_')) {
                $headerName = strtolower(str_replace('_', '-', substr($key, 5)));
                $headers[$headerName] = $value;
            } elseif ($key === 'CONTENT_TYPE') {
                $headers['content-type'] = $value;
            } elseif ($key === 'CONTENT_LENGTH') {
                $headers['content-length'] = $value;
            }
        }

        return $headers;
    }

    /**
     * @return array<string, mixed>
     */
    private static function parseJsonBody(string $rawBody, string $contentType): array
    {
        $trimmedBody = trim($rawBody);
        if ($trimmedBody === '') {
            return [];
        }

        if ($contentType !== '' && !str_contains(strtolower($contentType), 'application/json')) {
            return [];
        }

        try {
            $decoded = json_decode($trimmedBody, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidArgumentException('Malformed JSON request body.', 0, $exception);
        }

        if (!is_array($decoded)) {
            throw new InvalidArgumentException('JSON request body must be a valid JSON object.');
        }

        return $decoded;
    }
}
