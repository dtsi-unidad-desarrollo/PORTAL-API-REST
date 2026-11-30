<?php

declare(strict_types=1);

namespace App\Interfaces\Controllers;

use App\Application\Interfaces\CryptoServiceInterface;
use App\Interfaces\Http\Request;
use App\Interfaces\Http\Response;
use App\Interfaces\Presenters\JsonPresenter;

final readonly class CryptoController
{
    public function __construct(
        private CryptoServiceInterface $cryptoService,
        private JsonPresenter $presenter,
    ) {
    }

    public function publicKey(Request $request): Response
    {
        $enabled = $this->cryptoService->isEnabled();
        $serverPublicKey = $enabled ? $this->cryptoService->getServerPublicKey() : null;

        return $this->presenter->success(
            data: [
                'e2ee_enabled' => $enabled,
                'e2ee_required' => $this->cryptoService->isRequired(),
                'algorithm' => 'sodium_crypto_box_seal',
                'encoding' => 'base64',
                'server_public_key' => $serverPublicKey,
            ],
            message: $enabled
                ? 'Server E2EE public key retrieved successfully.'
                : 'E2EE is currently disabled by environment configuration.',
            statusCode: 200,
        );
    }
}
