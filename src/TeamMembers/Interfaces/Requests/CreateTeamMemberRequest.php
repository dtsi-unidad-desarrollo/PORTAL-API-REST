<?php

declare(strict_types=1);

namespace App\TeamMembers\Interfaces\Requests;

use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Requests\RequestValidator;
use App\TeamMembers\Application\DTOs\CreateTeamMemberRequestDTO;

final class CreateTeamMemberRequest
{
    public static function fromHttpRequest(Request $request): CreateTeamMemberRequestDTO
    {
        $dependencySlug = RequestValidator::requireValidSlug($request, 'slug', 'slug', 100);
        $body = $request->getParsedBody();

        return new CreateTeamMemberRequestDTO(
            dependency_slug: $dependencySlug,
            full_name: RequestValidator::requireNonEmptyString($body, 'full_name', 255),
            position: RequestValidator::requireNonEmptyString($body, 'position', 255),
            bio: RequestValidator::optionalString($body, 'bio', 10000),
            photo_url: RequestValidator::optionalUrlOrPath($body, 'photo_url', 1000),
            is_founder: RequestValidator::requireBool($body, 'is_founder', false),
            sort_order: RequestValidator::optionalInt($body, 'sort_order', 0, 100000, 0) ?? 0,
            is_active: RequestValidator::requireBool($body, 'is_active', true),
        );
    }
}
