<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Security;

use App\Shared\Application\Interfaces\CryptoServiceInterface;
use InvalidArgumentException;
use Override;
use RuntimeException;
use SodiumException;

final class SodiumCryptoService implements CryptoServiceInterface
{
    public function __construct(
        private readonly bool $enabled,
        private readonly bool $required,
        private readonly string $serverPublicKeyBase64,
        private readonly string $serverSecretKeyBase64,
    ) {
    }

    #[Override]
    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    #[Override]
    public function isRequired(): bool
    {
        return $this->enabled && $this->required;
    }

    #[Override]
    public function getServerPublicKey(): string
    {
        $publicKey = $this->decodeServerPublicKey();
        sodium_memzero($publicKey);

        return $this->serverPublicKeyBase64;
    }

    #[Override]
    public function sealForPublicKey(string $plaintext, string $recipientPublicKeyBase64): string
    {
        $recipientPublicKey = '';

        try {
            $recipientPublicKey = $this->decodeKey(
                $recipientPublicKeyBase64,
                SODIUM_CRYPTO_BOX_PUBLICKEYBYTES,
                'client public key',
                isClientInput: true,
            );

            $ciphertext = sodium_crypto_box_seal($plaintext, $recipientPublicKey);

            return sodium_bin2base64($ciphertext, SODIUM_BASE64_VARIANT_ORIGINAL);
        } catch (SodiumException $exception) {
            throw new InvalidArgumentException('Failed to seal payload for recipient public key.', 0, $exception);
        } finally {
            if ($recipientPublicKey !== '') {
                sodium_memzero($recipientPublicKey);
            }
        }
    }

    #[Override]
    public function sealWithServerPublicKey(string $plaintext): string
    {
        $serverPublicKey = '';

        try {
            $serverPublicKey = $this->decodeServerPublicKey();
            $ciphertext = sodium_crypto_box_seal($plaintext, $serverPublicKey);

            return sodium_bin2base64($ciphertext, SODIUM_BASE64_VARIANT_ORIGINAL);
        } catch (SodiumException $exception) {
            throw new RuntimeException('Failed to seal payload with server public key.', 0, $exception);
        } finally {
            if ($serverPublicKey !== '') {
                sodium_memzero($serverPublicKey);
            }
        }
    }

    #[Override]
    public function unsealWithServerKey(string $ciphertextBase64): string
    {
        if (trim($ciphertextBase64) === '') {
            throw new InvalidArgumentException('Encrypted payload cannot be empty.');
        }

        $publicKey = '';
        $secretKey = '';
        $keypair = '';
        $ciphertext = '';

        try {
            $publicKey = $this->decodeServerPublicKey();
            $secretKey = $this->decodeServerSecretKey();
            $keypair = sodium_crypto_box_keypair_from_secretkey_and_publickey($secretKey, $publicKey);

            $ciphertext = sodium_base642bin($ciphertextBase64, SODIUM_BASE64_VARIANT_ORIGINAL);
            if (strlen($ciphertext) <= SODIUM_CRYPTO_BOX_SEALBYTES) {
                throw new InvalidArgumentException('Encrypted payload length is invalid.');
            }

            $plaintext = sodium_crypto_box_seal_open($ciphertext, $keypair);
            if ($plaintext === false) {
                throw new InvalidArgumentException('Unable to decrypt E2EE payload with server key.');
            }

            return $plaintext;
        } catch (SodiumException $exception) {
            throw new InvalidArgumentException('Malformed E2EE base64 payload.', 0, $exception);
        } finally {
            if ($publicKey !== '') {
                sodium_memzero($publicKey);
            }
            if ($secretKey !== '') {
                sodium_memzero($secretKey);
            }
            if ($keypair !== '') {
                sodium_memzero($keypair);
            }
            if ($ciphertext !== '') {
                sodium_memzero($ciphertext);
            }
        }
    }

    /**
     * @return array{public_key: string, secret_key: string}
     */
    public static function generateKeyPairBase64(): array
    {
        $keypair = '';
        $publicKey = '';
        $secretKey = '';

        try {
            $keypair = sodium_crypto_box_keypair();
            $publicKey = sodium_crypto_box_publickey($keypair);
            $secretKey = sodium_crypto_box_secretkey($keypair);

            return [
                'public_key' => sodium_bin2base64($publicKey, SODIUM_BASE64_VARIANT_ORIGINAL),
                'secret_key' => sodium_bin2base64($secretKey, SODIUM_BASE64_VARIANT_ORIGINAL),
            ];
        } finally {
            if ($keypair !== '') {
                sodium_memzero($keypair);
            }
            if ($publicKey !== '') {
                sodium_memzero($publicKey);
            }
            if ($secretKey !== '') {
                sodium_memzero($secretKey);
            }
        }
    }

    private function decodeServerPublicKey(): string
    {
        return $this->decodeKey(
            $this->serverPublicKeyBase64,
            SODIUM_CRYPTO_BOX_PUBLICKEYBYTES,
            'server E2EE public key',
            isClientInput: false,
        );
    }

    private function decodeServerSecretKey(): string
    {
        return $this->decodeKey(
            $this->serverSecretKeyBase64,
            SODIUM_CRYPTO_BOX_SECRETKEYBYTES,
            'server E2EE secret key',
            isClientInput: false,
        );
    }

    private function decodeKey(
        string $keyBase64,
        int $expectedBytes,
        string $label,
        bool $isClientInput,
    ): string {
        if (trim($keyBase64) === '') {
            $message = sprintf('Missing %s configuration.', $label);

            throw $isClientInput
                ? new InvalidArgumentException($message)
                : new RuntimeException($message);
        }

        try {
            $decoded = sodium_base642bin($keyBase64, SODIUM_BASE64_VARIANT_ORIGINAL);
        } catch (SodiumException $exception) {
            $message = sprintf('Invalid base64 encoding for %s.', $label);

            throw $isClientInput
                ? new InvalidArgumentException($message, 0, $exception)
                : new RuntimeException($message, 0, $exception);
        }

        if (strlen($decoded) !== $expectedBytes) {
            sodium_memzero($decoded);
            $message = sprintf('Invalid byte length for %s.', $label);

            throw $isClientInput
                ? new InvalidArgumentException($message)
                : new RuntimeException($message);
        }

        return $decoded;
    }
}
