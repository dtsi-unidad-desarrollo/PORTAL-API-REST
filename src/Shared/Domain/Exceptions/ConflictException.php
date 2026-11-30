<?php

declare(strict_types=1);

namespace App\Shared\Domain\Exceptions;

final class ConflictException extends DomainException
{
    public function __construct(string $message = 'Resource conflict detected.')
    {
        parent::__construct($message);
    }
}
