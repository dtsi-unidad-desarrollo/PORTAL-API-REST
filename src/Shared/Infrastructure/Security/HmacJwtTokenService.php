<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Security;

use App\Shared\Application\DTOs\AuthenticatedUserDTO;
use App\Shared\Application\Interfaces\TokenServiceInterface;
use App\Shared\Domain\Exceptions\UnauthorizedException;
use JsonException;
use Override;
use RuntimeException;

final class HmacJwtTokenService implements TokenServiceInterface
{
    private const int MIN_SECRET_LENGTH = 32;

    public function __construct(
        private readonly string $secret,
        private readonly int $ttlSeconds = 3600,
        private readonly string $issuer = 'unellez_portal_api',
    ) {
        if ($this->ttlSeconds <= 0) {
            throw new RuntimeException('AUTH_TOKEN_TTL_SECONDS must be a positive integer.');
        }
    }

    #[Override]
    public function getTtlSeconds(): int
    {
        return $this->ttlSeconds;
    }

    #[Override]
    public function issueToken(
        string $userId,
        ?string $dependencyId,
        string $fullName,
        string $email,
        string $role,
    ): string {
        $secret = $this->requireValidSecret();
        $now = time();

        $header = [
            'alg' => 'HS256',
            'typ' => 'JWT',
        ];

        $payload = [
            'iss' => $this->issuer,
            'sub' => $userId,
            'dependency_id' => $dependencyId,
            'full_name' => $fullName,
            'email' => $email,
            'role' => $role,
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + $this->ttlSeconds,
            'jti' => bin2hex(random_bytes(16)),
        ];

        $encodedHeader = $this->base64UrlEncode(json_encode($header, JSON_THROW_ON_ERROR));
        $encodedPayload = $this->base64UrlEncode(json_encode($payload, JSON_THROW_ON_ERROR));
        $signingInput = $encodedHeader . '.' . $encodedPayload;
        $signature = hash_hmac('sha256', $signingInput, $secret, true);

        return $signingInput . '.' . $this->base64UrlEncode($signature);
    }

    #[Override]
    public function verifyToken(string $token): AuthenticatedUserDTO
    {
        $secret = $this->requireValidSecret();
        $segments = explode('.', trim($token));

        if (count($segments) !== 3) {
            throw new UnauthorizedException('Malformed authentication token.');
        }

        [$encodedHeader, $encodedPayload, $encodedSignature] = $segments;

        $rawHeader = $this->base64UrlDecode($encodedHeader);
        $rawPayload = $this->base64UrlDecode($encodedPayload);
        $providedSignature = $this->base64UrlDecode($encodedSignature);

        try {
            $header = json_decode($rawHeader, true, 512, JSON_THROW_ON_ERROR);
            $payload = json_decode($rawPayload, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new UnauthorizedException('Invalid authentication token encoding.');
        }

        if (!is_array($header) || !is_array($payload)) {
            throw new UnauthorizedException('Invalid authentication token structure.');
        }

        if (($header['alg'] ?? null) !== 'HS256' || ($header['typ'] ?? null) !== 'JWT') {
            throw new UnauthorizedException('Unsupported authentication token algorithm.');
        }

        $expectedSignature = hash_hmac('sha256', $encodedHeader . '.' . $encodedPayload, $secret, true);
        if (!hash_equals($expectedSignature, $providedSignature)) {
            throw new UnauthorizedException('Invalid authentication token signature.');
        }

        $now = time();
        $exp = $payload['exp'] ?? null;
        $nbf = $payload['nbf'] ?? null;
        $iat = $payload['iat'] ?? null;

        if (!is_int($exp) || !is_int($iat) || ($nbf !== null && !is_int($nbf))) {
            throw new UnauthorizedException('Invalid authentication token timestamps.');
        }

        if ($nbf !== null && $nbf > $now) {
            throw new UnauthorizedException('Authentication token is not yet valid.');
        }

        if ($exp <= $now) {
            throw new UnauthorizedException('Authentication token has expired.');
        }

        if (($payload['iss'] ?? null) !== $this->issuer) {
            throw new UnauthorizedException('Invalid authentication token issuer.');
        }

        $sub = $payload['sub'] ?? null;
        $email = $payload['email'] ?? null;
        $fullName = $payload['full_name'] ?? null;
        $role = $payload['role'] ?? null;
        $jti = $payload['jti'] ?? null;
        $dependencyId = $payload['dependency_id'] ?? null;

        if (
            !is_string($sub) || $sub === ''
            || !is_string($email) || $email === ''
            || !is_string($fullName) || $fullName === ''
            || !is_string($role) || $role === ''
            || !is_string($jti) || $jti === ''
            || ($dependencyId !== null && !is_string($dependencyId))
        ) {
            throw new UnauthorizedException('Incomplete authentication token claims.');
        }

        return new AuthenticatedUserDTO(
            user_id: $sub,
            dependency_id: $dependencyId,
            full_name: $fullName,
            email: $email,
            role: $role,
            issued_at: $iat,
            expires_at: $exp,
            token_id: $jti,
        );
    }

    private function requireValidSecret(): string
    {
        if (strlen($this->secret) < self::MIN_SECRET_LENGTH) {
            throw new RuntimeException('AUTH_TOKEN_SECRET must be configured with at least 32 characters.');
        }

        return $this->secret;
    }

    private function base64UrlEncode(string $binary): string
    {
        return rtrim(strtr(base64_encode($binary), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $encoded): string
    {
        $remainder = strlen($encoded) % 4;
        if ($remainder > 0) {
            $encoded .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($encoded, '-_', '+/'), true);
        if ($decoded === false) {
            throw new UnauthorizedException('Invalid base64url segment in authentication token.');
        }

        return $decoded;
    }
}
