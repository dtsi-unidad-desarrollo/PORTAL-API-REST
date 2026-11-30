<?php

declare(strict_types=1);

namespace App\Shared\Interfaces\Middlewares;

use App\Shared\Domain\Exceptions\ConflictException;
use App\Shared\Domain\Exceptions\DomainException;
use App\Shared\Domain\Exceptions\DomainValidationException;
use App\Shared\Domain\Exceptions\EntityNotFoundException;
use App\Shared\Domain\Exceptions\ForbiddenException;
use App\Shared\Domain\Exceptions\UnauthorizedException;
use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Http\Response;
use App\Shared\Interfaces\Presenters\JsonPresenter;
use InvalidArgumentException;
use Override;
use Throwable;

final class ExceptionHandlerMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly JsonPresenter $presenter,
        private readonly bool $debug = false,
    ) {
    }

    #[Override]
    public function handle(Request $request, callable $next): Response
    {
        try {
            return $next($request);
        } catch (UnauthorizedException $exception) {
            return $this->presenter->error(
                message: $exception->getMessage(),
                statusCode: 401,
                errors: ['authentication' => $exception->getMessage()],
            );
        } catch (ForbiddenException $exception) {
            return $this->presenter->error(
                message: $exception->getMessage(),
                statusCode: 403,
                errors: ['authorization' => $exception->getMessage()],
            );
        } catch (EntityNotFoundException $exception) {
            return $this->presenter->error(
                message: $exception->getMessage(),
                statusCode: 404,
                errors: ['resource' => $exception->getMessage()],
            );
        } catch (ConflictException $exception) {
            return $this->presenter->error(
                message: $exception->getMessage(),
                statusCode: 409,
                errors: ['conflict' => $exception->getMessage()],
            );
        } catch (DomainValidationException $exception) {
            return $this->presenter->error(
                message: $exception->getMessage(),
                statusCode: 422,
                errors: $exception->getErrors(),
            );
        } catch (DomainException|InvalidArgumentException $exception) {
            return $this->presenter->error(
                message: $exception->getMessage(),
                statusCode: 400,
                errors: ['request' => $exception->getMessage()],
            );
        } catch (Throwable $exception) {
            error_log(sprintf(
                '[%s] %s in %s:%d',
                $exception::class,
                $exception->getMessage(),
                $exception->getFile(),
                $exception->getLine(),
            ));

            $errors = $this->debug
                ? [
                    'exception' => $exception::class,
                    'detail' => $exception->getMessage(),
                ]
                : ['server' => 'An unexpected internal error occurred.'];

            return $this->presenter->error(
                message: 'Internal server error.',
                statusCode: 500,
                errors: $errors,
            );
        }
    }
}
