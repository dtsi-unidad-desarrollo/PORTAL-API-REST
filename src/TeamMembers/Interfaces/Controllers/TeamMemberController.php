<?php

declare(strict_types=1);

namespace App\TeamMembers\Interfaces\Controllers;

use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Http\Response;
use App\Shared\Interfaces\Presenters\JsonPresenter;
use App\Shared\Interfaces\Requests\RequestValidator;
use App\TeamMembers\Application\DTOs\TeamMemberResponseDTO;
use App\TeamMembers\Application\UseCases\CreateTeamMember;
use App\TeamMembers\Application\UseCases\DeleteTeamMember;
use App\TeamMembers\Application\UseCases\ListTeamMembers;
use App\TeamMembers\Application\UseCases\UpdateTeamMember;
use App\TeamMembers\Interfaces\Requests\CreateTeamMemberRequest;
use App\TeamMembers\Interfaces\Requests\ListTeamMembersRequest;
use App\TeamMembers\Interfaces\Requests\UpdateTeamMemberRequest;

final readonly class TeamMemberController
{
    public function __construct(
        private ListTeamMembers $listTeamMembers,
        private CreateTeamMember $createTeamMember,
        private UpdateTeamMember $updateTeamMember,
        private DeleteTeamMember $deleteTeamMember,
        private JsonPresenter $presenter,
    ) {
    }

    public function listByDependency(Request $request): Response
    {
        $requestDto = ListTeamMembersRequest::fromHttpRequest($request);
        $items = $this->listTeamMembers->execute($requestDto);

        return $this->presenter->success(
            data: array_map(
                static fn (TeamMemberResponseDTO $dto): array => $dto->toArray(),
                $items,
            ),
            message: 'Team members retrieved successfully.',
            statusCode: 200,
            meta: [
                'resource' => 'team_members',
                'dependency_slug' => $requestDto->dependency_slug,
                'total' => count($items),
            ],
        );
    }

    public function store(Request $request): Response
    {
        $actor = RequestValidator::requireAuthUser($request);
        $requestDto = CreateTeamMemberRequest::fromHttpRequest($request);
        $memberDto = $this->createTeamMember->execute($requestDto, $actor);

        return $this->presenter->success(
            data: $memberDto->toArray(),
            message: 'Team member created successfully.',
            statusCode: 201,
            meta: [
                'resource' => 'team_members',
                'dependency_slug' => $requestDto->dependency_slug,
            ],
        );
    }

    public function update(Request $request): Response
    {
        $actor = RequestValidator::requireAuthUser($request);
        $requestDto = UpdateTeamMemberRequest::fromHttpRequest($request);
        $memberDto = $this->updateTeamMember->execute($requestDto, $actor);

        return $this->presenter->success(
            data: $memberDto->toArray(),
            message: 'Team member updated successfully.',
            statusCode: 200,
            meta: [
                'resource' => 'team_members',
                'dependency_slug' => $requestDto->dependency_slug,
            ],
        );
    }

    public function destroy(Request $request): Response
    {
        $actor = RequestValidator::requireAuthUser($request);
        $dependencySlug = RequestValidator::requireValidSlug($request, 'slug', 'slug', 100);
        $id = RequestValidator::requireUuidParam($request, 'id', 'id');

        $this->deleteTeamMember->execute($dependencySlug, $id, $actor);

        return $this->presenter->success(
            data: ['id' => $id, 'deleted' => true],
            message: 'Team member deleted successfully.',
            statusCode: 200,
            meta: [
                'resource' => 'team_members',
                'dependency_slug' => $dependencySlug,
            ],
        );
    }
}
