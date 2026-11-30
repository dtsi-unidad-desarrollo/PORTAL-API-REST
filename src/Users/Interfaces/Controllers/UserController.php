<?php

declare(strict_types=1);

namespace App\Users\Interfaces\Controllers;

use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Http\Response;
use App\Shared\Interfaces\Presenters\JsonPresenter;
use App\Shared\Interfaces\Requests\RequestValidator;
use App\Users\Application\DTOs\UserResponseDTO;
use App\Users\Application\UseCases\CreateUser;
use App\Users\Application\UseCases\DeleteUser;
use App\Users\Application\UseCases\GetUserById;
use App\Users\Application\UseCases\ListUsers;
use App\Users\Application\UseCases\UpdateUser;
use App\Users\Interfaces\Requests\CreateUserRequest;
use App\Users\Interfaces\Requests\UpdateUserRequest;

final readonly class UserController
{
    public function __construct(
        private ListUsers $listUsers,
        private GetUserById $getUserById,
        private CreateUser $createUser,
        private UpdateUser $updateUser,
        private DeleteUser $deleteUser,
        private JsonPresenter $presenter,
    ) {
    }

    public function index(Request $request): Response
    {
        $items = $this->listUsers->execute();

        return $this->presenter->success(
            data: array_map(
                static fn (UserResponseDTO $dto): array => $dto->toArray(),
                $items,
            ),
            message: 'Users retrieved successfully.',
            statusCode: 200,
            meta: [
                'resource' => 'users',
                'total' => count($items),
            ],
        );
    }

    public function show(Request $request): Response
    {
        $userId = RequestValidator::requireUuidParam($request, 'id', 'id');
        $userDto = $this->getUserById->execute($userId);

        return $this->presenter->success(
            data: $userDto->toArray(),
            message: 'User retrieved successfully.',
            statusCode: 200,
            meta: ['resource' => 'users'],
        );
    }

    public function store(Request $request): Response
    {
        $requestDto = CreateUserRequest::fromHttpRequest($request);
        $userDto = $this->createUser->execute($requestDto);

        return $this->presenter->success(
            data: $userDto->toArray(),
            message: 'User created successfully.',
            statusCode: 201,
            meta: ['resource' => 'users'],
        );
    }

    public function update(Request $request): Response
    {
        $requestDto = UpdateUserRequest::fromHttpRequest($request);
        $userDto = $this->updateUser->execute($requestDto);

        return $this->presenter->success(
            data: $userDto->toArray(),
            message: 'User updated successfully.',
            statusCode: 200,
            meta: ['resource' => 'users'],
        );
    }

    public function destroy(Request $request): Response
    {
        $actor = RequestValidator::requireAuthUser($request);
        $userId = RequestValidator::requireUuidParam($request, 'id', 'id');
        $this->deleteUser->execute($userId, $actor);

        return $this->presenter->success(
            data: ['id' => $userId, 'deleted' => true],
            message: 'User deleted successfully.',
            statusCode: 200,
            meta: ['resource' => 'users'],
        );
    }
}
