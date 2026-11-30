<?php

declare(strict_types=1);

namespace App\Shared\Interfaces\Requests;

use App\Shared\Application\DTOs\AuthenticatedUserDTO;
use App\Shared\Domain\Exceptions\DomainValidationException;
use App\Shared\Domain\Exceptions\UnauthorizedException;
use App\Shared\Interfaces\Http\Request;
use DateTimeImmutable;

final class RequestValidator
{
    private const string SLUG_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';
    private const string UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';
    private const string SNAKE_CASE_KEY_PATTERN = '/^[a-z][a-z0-9_]*$/';

    public static function requireAuthUser(Request $request): AuthenticatedUserDTO
    {
        $authUser = $request->getAttribute('auth_user');
        if (!$authUser instanceof AuthenticatedUserDTO) {
            throw new UnauthorizedException('Authentication is required.');
        }

        return $authUser;
    }

    public static function requireValidSlug(
        Request $request,
        string $paramName = 'slug',
        string $errorField = 'slug',
        int $maxLength = 100,
    ): string {
        $rawSlug = trim((string) ($request->getRouteParam($paramName) ?? ''));

        return self::validateSlugValue($rawSlug, $errorField, $maxLength);
    }

    /**
     * @param array<string, mixed> $body
     */
    public static function requireBodySlug(array $body, string $field = 'slug', int $maxLength = 100): string
    {
        $raw = $body[$field] ?? null;
        if (!is_string($raw)) {
            throw new DomainValidationException(
                'Validation failed.',
                [$field => 'Must be a valid slug string.'],
            );
        }

        return self::validateSlugValue(trim($raw), $field, $maxLength);
    }

    public static function optionalValidSlug(
        mixed $rawValue,
        string $errorField,
        int $maxLength = 120,
    ): ?string {
        if ($rawValue === null || $rawValue === '') {
            return null;
        }

        if (!is_string($rawValue)) {
            throw new DomainValidationException(
                'Validation failed.',
                [$errorField => 'Must be a valid slug string.'],
            );
        }

        $trimmed = trim($rawValue);
        if ($trimmed === '') {
            return null;
        }

        return self::validateSlugValue($trimmed, $errorField, $maxLength);
    }

    public static function requireUuidParam(
        Request $request,
        string $paramName = 'id',
        string $errorField = 'id',
    ): string {
        $raw = trim((string) ($request->getRouteParam($paramName) ?? ''));

        return self::requireValidUuid($raw, $errorField);
    }

    public static function requireValidUuid(string $value, string $errorField): string
    {
        $trimmed = strtolower(trim($value));
        if ($trimmed === '' || preg_match(self::UUID_PATTERN, $trimmed) !== 1) {
            throw new DomainValidationException(
                'Validation failed.',
                [$errorField => 'Must be a valid UUID string.'],
            );
        }

        return $trimmed;
    }

    public static function optionalUuid(mixed $rawValue, string $errorField): ?string
    {
        if ($rawValue === null || $rawValue === '') {
            return null;
        }

        if (!is_string($rawValue)) {
            throw new DomainValidationException(
                'Validation failed.',
                [$errorField => 'Must be a valid UUID string or null.'],
            );
        }

        $trimmed = trim($rawValue);
        if ($trimmed === '') {
            return null;
        }

        return self::requireValidUuid($trimmed, $errorField);
    }

    /**
     * @param array<string, mixed> $body
     */
    public static function requireNonEmptyString(array $body, string $field, int $maxLength = 255): string
    {
        $raw = $body[$field] ?? null;
        if (!is_string($raw)) {
            throw new DomainValidationException(
                'Validation failed.',
                [$field => 'Must be a non-empty string.'],
            );
        }

        $trimmed = trim($raw);
        if ($trimmed === '' || mb_strlen($trimmed) > $maxLength) {
            throw new DomainValidationException(
                'Validation failed.',
                [$field => sprintf('Must be 1 to %d characters.', $maxLength)],
            );
        }

        return $trimmed;
    }

    /**
     * @param array<string, mixed> $body
     */
    public static function optionalString(array $body, string $field, int $maxLength = 10000): ?string
    {
        if (!array_key_exists($field, $body) || $body[$field] === null) {
            return null;
        }

        if (!is_string($body[$field])) {
            throw new DomainValidationException(
                'Validation failed.',
                [$field => 'Must be a string or null.'],
            );
        }

        $trimmed = trim($body[$field]);
        if ($trimmed === '') {
            return null;
        }

        if (mb_strlen($trimmed) > $maxLength) {
            throw new DomainValidationException(
                'Validation failed.',
                [$field => sprintf('Must not exceed %d characters.', $maxLength)],
            );
        }

        return $trimmed;
    }

    /**
     * @param array<string, mixed> $body
     */
    public static function requireEmail(array $body, string $field = 'email'): string
    {
        $raw = $body[$field] ?? null;
        if (!is_string($raw)) {
            throw new DomainValidationException(
                'Validation failed.',
                [$field => 'Must be a valid email address.'],
            );
        }

        $normalized = strtolower(trim($raw));
        if ($normalized === '' || mb_strlen($normalized) > 255 || filter_var($normalized, FILTER_VALIDATE_EMAIL) === false) {
            throw new DomainValidationException(
                'Validation failed.',
                [$field => 'Must be a valid email address (max 255 chars).'],
            );
        }

        return $normalized;
    }

    /**
     * @param array<string, mixed> $body
     */
    public static function requireUrlOrPath(array $body, string $field, int $maxLength = 1000): string
    {
        $value = self::requireNonEmptyString($body, $field, $maxLength);
        self::assertSafeUrlOrPath($value, $field);

        return $value;
    }

    /**
     * @param array<string, mixed> $body
     */
    public static function optionalUrlOrPath(array $body, string $field, int $maxLength = 1000): ?string
    {
        $value = self::optionalString($body, $field, $maxLength);
        if ($value === null) {
            return null;
        }

        self::assertSafeUrlOrPath($value, $field);

        return $value;
    }

    public static function optionalBool(mixed $rawValue, string $errorField): ?bool
    {
        if ($rawValue === null || $rawValue === '') {
            return null;
        }

        if (is_bool($rawValue)) {
            return $rawValue;
        }

        if (!is_string($rawValue) && !is_int($rawValue)) {
            throw new DomainValidationException(
                'Validation failed.',
                [$errorField => 'Must be a valid boolean (true, false, 1, or 0).'],
            );
        }

        return match (strtolower(trim((string) $rawValue))) {
            '1', 'true' => true,
            '0', 'false' => false,
            default => throw new DomainValidationException(
                'Validation failed.',
                [$errorField => 'Must be a valid boolean (true, false, 1, or 0).'],
            ),
        };
    }

    /**
     * @param array<string, mixed> $body
     */
    public static function requireBool(array $body, string $field, ?bool $default = null): bool
    {
        if (!array_key_exists($field, $body) || $body[$field] === null) {
            if ($default !== null) {
                return $default;
            }

            throw new DomainValidationException(
                'Validation failed.',
                [$field => 'Field is required and must be a boolean.'],
            );
        }

        $parsed = self::optionalBool($body[$field], $field);
        if ($parsed === null) {
            throw new DomainValidationException(
                'Validation failed.',
                [$field => 'Must be a valid boolean.'],
            );
        }

        return $parsed;
    }

    /**
     * @param array<string, mixed> $body
     */
    public static function optionalBodyBool(array $body, string $field): ?bool
    {
        if (!array_key_exists($field, $body)) {
            return null;
        }

        return self::optionalBool($body[$field], $field);
    }

    /**
     * @param array<string, mixed> $body
     */
    public static function optionalInt(
        array $body,
        string $field,
        int $min = 0,
        int $max = 2147483647,
        ?int $default = null,
    ): ?int {
        if (!array_key_exists($field, $body) || $body[$field] === null || $body[$field] === '') {
            return $default;
        }

        $raw = $body[$field];
        if (is_bool($raw) || is_float($raw)) {
            throw new DomainValidationException(
                'Validation failed.',
                [$field => sprintf('Must be an integer between %d and %d.', $min, $max)],
            );
        }

        $validated = filter_var($raw, FILTER_VALIDATE_INT);
        if ($validated === false || $validated < $min || $validated > $max) {
            throw new DomainValidationException(
                'Validation failed.',
                [$field => sprintf('Must be an integer between %d and %d.', $min, $max)],
            );
        }

        return $validated;
    }

    /**
     * @param array<string, mixed> $body
     * @param list<string>         $allowed
     */
    public static function requireEnum(
        array $body,
        string $field,
        array $allowed,
        ?string $default = null,
    ): string {
        if (!array_key_exists($field, $body) || $body[$field] === null || $body[$field] === '') {
            if ($default !== null) {
                return $default;
            }

            throw new DomainValidationException(
                'Validation failed.',
                [$field => sprintf('Must be one of: %s.', implode(', ', $allowed))],
            );
        }

        $raw = $body[$field];
        if (!is_string($raw) || !in_array(trim($raw), $allowed, true)) {
            throw new DomainValidationException(
                'Validation failed.',
                [$field => sprintf('Must be one of: %s.', implode(', ', $allowed))],
            );
        }

        return trim($raw);
    }

    /**
     * @param array<string, mixed> $body
     * @return array<string, mixed>|null
     */
    public static function optionalJsonObject(
        array $body,
        string $field,
        bool $enforceSnakeCase = true,
    ): ?array {
        if (!array_key_exists($field, $body) || $body[$field] === null) {
            return null;
        }

        $value = $body[$field];
        if (!is_array($value) || ($value !== [] && array_is_list($value))) {
            throw new DomainValidationException(
                'Validation failed.',
                [$field => 'Must be a JSON object.'],
            );
        }

        if ($enforceSnakeCase) {
            self::assertSnakeCaseKeys($value, $field);
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $body
     */
    public static function optionalIsoDateTime(array $body, string $field): ?DateTimeImmutable
    {
        $raw = self::optionalString($body, $field, 64);
        if ($raw === null) {
            return null;
        }

        try {
            return new DateTimeImmutable($raw);
        } catch (\Throwable) {
            throw new DomainValidationException(
                'Validation failed.',
                [$field => 'Must be a valid ISO-8601 date/time string.'],
            );
        }
    }

    public static function optionalSearchTerm(
        mixed $rawValue,
        string $errorField = 'search',
        int $maxLength = 120,
    ): ?string {
        if ($rawValue === null || $rawValue === '') {
            return null;
        }

        if (!is_string($rawValue)) {
            throw new DomainValidationException(
                'Validation failed.',
                [$errorField => 'Must be a string.'],
            );
        }

        $trimmed = trim($rawValue);
        if ($trimmed === '') {
            return null;
        }

        if (mb_strlen($trimmed) > $maxLength) {
            throw new DomainValidationException(
                'Validation failed.',
                [$errorField => sprintf('Must not exceed %d characters.', $maxLength)],
            );
        }

        return $trimmed;
    }

    /**
     * @return array{page: int, per_page: int}
     */
    public static function pagination(
        Request $request,
        int $defaultPerPage = 15,
        int $maxPerPage = 100,
    ): array {
        $errors = [];

        $page = self::parseBoundedInt(
            $request->getQueryParam('page'),
            default: 1,
            min: 1,
            max: 100000,
            fieldName: 'page',
            errors: $errors,
        );

        $perPage = self::parseBoundedInt(
            $request->getQueryParam('per_page'),
            default: $defaultPerPage,
            min: 1,
            max: $maxPerPage,
            fieldName: 'per_page',
            errors: $errors,
        );

        if ($errors !== []) {
            throw new DomainValidationException('Invalid pagination parameters.', $errors);
        }

        return [
            'page' => $page,
            'per_page' => $perPage,
        ];
    }

    private static function validateSlugValue(string $slug, string $errorField, int $maxLength): string
    {
        if ($slug === '' || strlen($slug) > $maxLength || preg_match(self::SLUG_PATTERN, $slug) !== 1) {
            throw new DomainValidationException(
                sprintf('Invalid %s parameter.', $errorField),
                [
                    $errorField => sprintf(
                        'Must be 1 to %d characters of lowercase letters, numbers, and hyphens.',
                        $maxLength,
                    ),
                ],
            );
        }

        return $slug;
    }

    private static function assertSafeUrlOrPath(string $value, string $field): void
    {
        if (str_starts_with($value, '/') && !str_starts_with($value, '//')) {
            return;
        }

        $scheme = parse_url($value, PHP_URL_SCHEME);
        if (
            !is_string($scheme)
            || !in_array(strtolower($scheme), ['http', 'https'], true)
            || filter_var($value, FILTER_VALIDATE_URL) === false
        ) {
            throw new DomainValidationException(
                'Validation failed.',
                [$field => 'Must be a valid http(s) URL or relative path starting with "/".'],
            );
        }
    }

    /**
     * @param array<int|string, mixed> $data
     */
    private static function assertSnakeCaseKeys(array $data, string $parentField): void
    {
        foreach ($data as $key => $value) {
            if (is_string($key) && preg_match(self::SNAKE_CASE_KEY_PATTERN, $key) !== 1) {
                throw new DomainValidationException(
                    'Validation failed.',
                    [$parentField => sprintf('JSON key "%s" must follow strict snake_case.', $key)],
                );
            }

            if (is_array($value)) {
                self::assertSnakeCaseKeys($value, $parentField);
            }
        }
    }

    /**
     * @param array<string, string> $errors
     */
    private static function parseBoundedInt(
        mixed $rawValue,
        int $default,
        int $min,
        int $max,
        string $fieldName,
        array &$errors,
    ): int {
        if ($rawValue === null || $rawValue === '') {
            return $default;
        }

        if (is_string($rawValue)) {
            $rawValue = trim($rawValue);
        }

        $validated = filter_var($rawValue, FILTER_VALIDATE_INT);
        if ($validated === false || $validated < $min || $validated > $max) {
            $errors[$fieldName] = sprintf('Must be an integer between %d and %d.', $min, $max);

            return $default;
        }

        return $validated;
    }
}
