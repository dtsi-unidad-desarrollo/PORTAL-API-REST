<?php

declare(strict_types=1);

namespace App\Shared\Domain\Exceptions;

final class ForbiddenException extends DomainException
{
    public function __construct(string $message = 'You do not have permission to perform this action.')
    {
        parent::__construct($message);
    }
}
