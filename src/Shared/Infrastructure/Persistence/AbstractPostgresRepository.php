<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence;

use DateTimeImmutable;
use PDOException;
use stdClass;

abstract class AbstractPostgresRepository
{
    public function __construct(
        protected readonly PostgresConnection $connection,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function encodeJsonObject(array $data): string
    {
        return json_encode(
            $data === [] ? new stdClass() : $data,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );
    }

    protected function isUniqueViolation(PDOException $exception): bool
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());

        return $sqlState === '23505';
    }

    protected function isForeignKeyViolation(PDOException $exception): bool
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());

        return in_array($sqlState, ['23503', '23001'], true);
    }

    /**
     * @return array<string, mixed>
     */
    protected function decodeJsonObject(mixed $raw): array
    {
        if (is_array($raw)) {
            return $raw;
        }

        if (!is_string($raw) || trim($raw) === '') {
            return [];
        }

        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

        return is_array($decoded) ? $decoded : [];
    }

    protected function toBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    protected function toNullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return (string) $value;
    }

    protected function toDateTime(mixed $value): DateTimeImmutable
    {
        return new DateTimeImmutable((string) $value);
    }

    protected function toNullableDateTime(mixed $value): ?DateTimeImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }

        return new DateTimeImmutable((string) $value);
    }
}
