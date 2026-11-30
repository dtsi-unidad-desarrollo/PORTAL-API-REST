<?php

declare(strict_types=1);

namespace App\Shared\Application\Interfaces;

interface PasswordHasherInterface
{
    public function hash(string $plainPassword): string;

    public function verify(string $plainPassword, string $passwordHash): bool;

    public function needsRehash(string $passwordHash): bool;
}
