<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Shared\Infrastructure\Security\SodiumCryptoService;

$keys = SodiumCryptoService::generateKeyPairBase64();
$authSecret = bin2hex(random_bytes(32));

echo "# Add these Libsodium X25519 and JWT keys to your .env file:\n";
echo 'E2EE_PUBLIC_KEY=' . $keys['public_key'] . "\n";
echo 'E2EE_SECRET_KEY=' . $keys['secret_key'] . "\n";
echo 'AUTH_TOKEN_SECRET=' . $authSecret . "\n";
