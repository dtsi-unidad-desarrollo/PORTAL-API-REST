<?php

declare(strict_types=1);

namespace App\Shared\Application\Interfaces;

interface CryptoServiceInterface
{
    public function isEnabled(): bool;

    public function isRequired(): bool;

    public function getServerPublicKey(): string;

    public function sealForPublicKey(string $plaintext, string $recipientPublicKeyBase64): string;

    public function sealWithServerPublicKey(string $plaintext): string;

    public function unsealWithServerKey(string $ciphertextBase64): string;
}
