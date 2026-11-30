<?php

declare(strict_types=1);

namespace App\Shared\Domain\Exceptions;

final class DomainValidationException extends DomainException
{
    /**
     * @param array<string, string> $errors
     */
    public function __construct(
        string $message,
        private readonly array $errors = [],
    ) {
        parent::__construct($message);
    }

    /**
     * @return array<string, string>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }
}
