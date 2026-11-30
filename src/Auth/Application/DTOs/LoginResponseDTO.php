<?php

declare(strict_types=1);

namespace App\Auth\Application\DTOs;

use App\Users\Application\DTOs\UserResponseDTO;

final readonly class LoginResponseDTO
{
    public function __construct(
        public string $access_token,
        public string $token_type,
        public int $expires_in,
        public UserResponseDTO $user,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'access_token' => $this->access_token,
            'token_type' => $this->token_type,
            'expires_in' => $this->expires_in,
            'user' => $this->user->toArray(),
        ];
    }
}
