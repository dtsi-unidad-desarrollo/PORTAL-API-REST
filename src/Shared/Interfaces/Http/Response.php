<?php

declare(strict_types=1);

namespace App\Shared\Interfaces\Http;

final class Response
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        private readonly int $statusCode,
        private readonly string $body = '',
        private readonly array $headers = [],
    ) {
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    /**
     * @return array<string, string>
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    public function withHeader(string $name, string $value): self
    {
        $headers = $this->headers;
        $headers[$name] = $value;

        return new self(
            statusCode: $this->statusCode,
            body: $this->body,
            headers: $headers,
        );
    }

    public function withBody(string $body): self
    {
        return new self(
            statusCode: $this->statusCode,
            body: $body,
            headers: $this->headers,
        );
    }

    public function send(): void
    {
        http_response_code($this->statusCode);

        foreach ($this->headers as $name => $value) {
            header(sprintf('%s: %s', $name, $value));
        }

        if ($this->statusCode !== 204 && $this->body !== '') {
            echo $this->body;
        }
    }
}
