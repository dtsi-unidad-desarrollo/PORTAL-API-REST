<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Infrastructure\Security\SodiumCryptoService;

$keys = SodiumCryptoService::generateKeyPairBase64();

echo "# Add these Libsodium X25519 keys to your .env file:\n";
echo 'E2EE_PUBLIC_KEY=' . $keys['public_key'] . "\n";
echo 'E2EE_SECRET_KEY=' . $keys['secret_key'] . "\n";
