<?php

declare(strict_types=1);

namespace App\Shared\Domain\Exceptions;

final class UnauthorizedException extends DomainException
{
    public function __construct(string $message = 'Authentication is required.')
    {
        parent::__construct($message);
    }
}
