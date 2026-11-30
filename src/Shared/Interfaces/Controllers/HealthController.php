<?php

declare(strict_types=1);

namespace App\Shared\Interfaces\Controllers;

use App\Shared\Application\Interfaces\CryptoServiceInterface;
use App\Shared\Infrastructure\Persistence\PostgresConnection;
use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Http\Response;
use App\Shared\Interfaces\Presenters\JsonPresenter;
use DateTimeImmutable;
use DateTimeInterface;

final readonly class HealthController
{
    public function __construct(
        private PostgresConnection $connection,
        private CryptoServiceInterface $cryptoService,
        private JsonPresenter $presenter,
        private string $appName,
        private string $appEnvironment,
    ) {
    }

    public function check(Request $request): Response
    {
        $databaseOk = $this->connection->ping();
        $statusCode = $databaseOk ? 200 : 503;

        $data = [
            'service' => $this->appName,
            'environment' => $this->appEnvironment,
            'php_version' => PHP_VERSION,
            'database_status' => $databaseOk ? 'connected' : 'unavailable',
            'e2ee_enabled' => $this->cryptoService->isEnabled(),
            'e2ee_required' => $this->cryptoService->isRequired(),
            'timestamp' => (new DateTimeImmutable())->format(DateTimeInterface::ATOM),
        ];

        if (!$databaseOk) {
            return $this->presenter->error(
                message: 'Service degraded: database connection unavailable.',
                statusCode: $statusCode,
                errors: ['database' => 'PostgreSQL health check failed.'],
                meta: $data,
            );
        }

        return $this->presenter->success(
            data: $data,
            message: 'Service is healthy.',
            statusCode: $statusCode,
        );
    }
}
