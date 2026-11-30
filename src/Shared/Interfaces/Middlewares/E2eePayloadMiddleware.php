<?php

declare(strict_types=1);

namespace App\Shared\Interfaces\Middlewares;

use App\Shared\Application\Interfaces\CryptoServiceInterface;
use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Http\Response;
use App\Shared\Interfaces\Presenters\JsonPresenter;
use InvalidArgumentException;
use JsonException;
use Override;

final class E2eePayloadMiddleware implements MiddlewareInterface
{
    private const array PUBLIC_PLAINTEXT_PATHS = [
        '/api/v1/health',
        '/api/v1/e2ee/public_key',
    ];

    private const array WRITE_METHODS = [
        'POST',
        'PUT',
        'PATCH',
        'DELETE',
    ];

    public function __construct(
        private readonly CryptoServiceInterface $cryptoService,
        private readonly JsonPresenter $presenter,
    ) {
    }

    #[Override]
    public function handle(Request $request, callable $next): Response
    {
        if (!$this->cryptoService->isEnabled()) {
            return $next($request)->withHeader('X-E2EE-Mode', 'disabled');
        }

        $isExcludedPath = in_array($request->getPath(), self::PUBLIC_PLAINTEXT_PATHS, true);

        $decryptedRequest = $this->decryptIncomingPayloadIfPresent($request, $isExcludedPath);
        if ($decryptedRequest instanceof Response) {
            return $decryptedRequest;
        }

        $response = $next($decryptedRequest);

        if ($isExcludedPath || $response->getStatusCode() === 204 || $response->getBody() === '') {
            return $response->withHeader('X-E2EE-Mode', 'plaintext_exempt');
        }

        $clientPublicKey = trim((string) ($decryptedRequest->getHeader('X-Client-Public-Key') ?? ''));

        if ($clientPublicKey === '') {
            if ($this->cryptoService->isRequired()) {
                return $this->presenter->error(
                    message: 'Missing required X-Client-Public-Key header for E2EE response.',
                    statusCode: 400,
                    errors: ['x_client_public_key' => 'Base64 X25519 client public key is required.'],
                );
            }

            return $response->withHeader('X-E2EE-Mode', 'optional');
        }

        try {
            $sealedPayload = $this->cryptoService->sealForPublicKey($response->getBody(), $clientPublicKey);
        } catch (InvalidArgumentException $exception) {
            return $this->presenter->error(
                message: 'Invalid client E2EE public key.',
                statusCode: 400,
                errors: ['x_client_public_key' => $exception->getMessage()],
            );
        }

        $encryptedResponse = $this->presenter->success(
            data: [
                'algorithm' => 'sodium_crypto_box_seal',
                'encoding' => 'base64',
                'encrypted_payload' => $sealedPayload,
            ],
            message: 'Encrypted E2EE response payload.',
            statusCode: $response->getStatusCode(),
            meta: [
                'e2ee' => true,
                'original_status_code' => $response->getStatusCode(),
            ],
        );

        return $encryptedResponse
            ->withHeader('X-E2EE-Mode', 'encrypted')
            ->withHeader('X-E2EE-Algorithm', 'sodium_crypto_box_seal');
    }

    private function decryptIncomingPayloadIfPresent(Request $request, bool $isExcludedPath): Request|Response
    {
        $body = $request->getParsedBody();

        if (isset($body['encrypted_payload'])) {
            if (!is_string($body['encrypted_payload']) || trim($body['encrypted_payload']) === '') {
                return $this->presenter->error(
                    message: 'Invalid encrypted_payload field.',
                    statusCode: 400,
                    errors: ['encrypted_payload' => 'Must be a non-empty base64 string.'],
                );
            }

            try {
                $decryptedJson = $this->cryptoService->unsealWithServerKey($body['encrypted_payload']);
                $decoded = json_decode($decryptedJson, true, 512, JSON_THROW_ON_ERROR);
                sodium_memzero($decryptedJson);
            } catch (InvalidArgumentException|JsonException $exception) {
                return $this->presenter->error(
                    message: 'Unable to decrypt or parse E2EE request payload.',
                    statusCode: 400,
                    errors: ['encrypted_payload' => $exception->getMessage()],
                );
            }

            if (!is_array($decoded)) {
                return $this->presenter->error(
                    message: 'Decrypted E2EE payload must represent a JSON object.',
                    statusCode: 400,
                    errors: ['encrypted_payload' => 'Expected JSON object after decryption.'],
                );
            }

            if (isset($decoded['timestamp'])) {
                $timestamp = $decoded['timestamp'];
                if (!is_int($timestamp) || abs(time() - $timestamp) > 300) {
                    return $this->presenter->error(
                        message: 'E2EE payload timestamp is expired or invalid.',
                        statusCode: 400,
                        errors: ['timestamp' => 'Must be a valid Unix timestamp within 300 seconds.'],
                    );
                }
            }

            return $request
                ->withParsedBody($decoded)
                ->withAttribute('e2ee_request_decrypted', true);
        }

        if (
            !$isExcludedPath
            && $this->cryptoService->isRequired()
            && in_array($request->getMethod(), self::WRITE_METHODS, true)
        ) {
            return $this->presenter->error(
                message: 'E2EE encrypted request payload is required.',
                statusCode: 400,
                errors: ['encrypted_payload' => 'Provide a sealed base64 payload encrypted with server public key.'],
            );
        }

        return $request;
    }
}
