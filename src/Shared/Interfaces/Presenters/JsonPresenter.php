<?php

declare(strict_types=1);

namespace App\Shared\Interfaces\Presenters;

use App\Shared\Interfaces\Http\Response;
use stdClass;

final class JsonPresenter
{
    /**
     * @param array<string, mixed>|list<mixed>|null $data
     * @param array<string, mixed>|null             $meta
     * @param array<string, string>|null            $headers
     */
    public function success(
        array|null $data = null,
        string $message = 'Operation completed successfully.',
        int $statusCode = 200,
        ?array $meta = null,
        ?array $headers = null,
    ): Response {
        $payload = [
            'status' => 'success',
            'message' => $message,
            'data' => $data,
            'meta' => $meta ?? new stdClass(),
            'errors' => null,
        ];

        return $this->buildResponse($payload, $statusCode, $headers ?? []);
    }

    /**
     * @param array<string, string>|list<string>|null $errors
     * @param array<string, mixed>|null               $meta
     * @param array<string, string>|null              $headers
     */
    public function error(
        string $message,
        int $statusCode,
        ?array $errors = null,
        ?array $meta = null,
        ?array $headers = null,
    ): Response {
        $payload = [
            'status' => 'error',
            'message' => $message,
            'data' => null,
            'meta' => $meta ?? new stdClass(),
            'errors' => $errors ?? new stdClass(),
        ];

        return $this->buildResponse($payload, $statusCode, $headers ?? []);
    }

    /**
     * @param array<string, mixed>  $payload
     * @param array<string, string> $headers
     */
    private function buildResponse(array $payload, int $statusCode, array $headers): Response
    {
        $encoded = json_encode(
            $payload,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );

        $defaultHeaders = [
            'Content-Type' => 'application/json; charset=utf-8',
            'Cache-Control' => 'no-store',
        ];

        return new Response(
            statusCode: $statusCode,
            body: $encoded,
            headers: array_merge($defaultHeaders, $headers),
        );
    }
}
