<?php

declare(strict_types=1);

namespace App\TeamMembers\Interfaces\Requests;

use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Requests\RequestValidator;
use App\TeamMembers\Application\DTOs\ListTeamMembersRequestDTO;

final class ListTeamMembersRequest
{
    public static function fromHttpRequest(Request $request): ListTeamMembersRequestDTO
    {
        return new ListTeamMembersRequestDTO(
            dependency_slug: RequestValidator::requireValidSlug($request, 'slug', 'slug', 100),
            is_founder: RequestValidator::optionalBool($request->getQueryParam('is_founder'), 'is_founder'),
        );
    }
}
