<?php

declare(strict_types=1);

namespace App\TeamMembers\Interfaces\Requests;

use App\Shared\Domain\Exceptions\DomainValidationException;
use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Requests\RequestValidator;
use App\TeamMembers\Application\DTOs\UpdateTeamMemberRequestDTO;

final class UpdateTeamMemberRequest
{
    public static function fromHttpRequest(Request $request): UpdateTeamMemberRequestDTO
    {
        $dependencySlug = RequestValidator::requireValidSlug($request, 'slug', 'slug', 100);
        $id = RequestValidator::requireUuidParam($request, 'id', 'id');
        $body = $request->getParsedBody();

        $fullName = array_key_exists('full_name', $body)
            ? RequestValidator::requireNonEmptyString($body, 'full_name', 255)
            : null;
        $position = array_key_exists('position', $body)
            ? RequestValidator::requireNonEmptyString($body, 'position', 255)
            : null;
        $updateBio = array_key_exists('bio', $body);
        $bio = $updateBio ? RequestValidator::optionalString($body, 'bio', 10000) : null;
        $updatePhotoUrl = array_key_exists('photo_url', $body);
        $photoUrl = $updatePhotoUrl ? RequestValidator::optionalUrlOrPath($body, 'photo_url', 1000) : null;
        $isFounder = array_key_exists('is_founder', $body)
            ? RequestValidator::requireBool($body, 'is_founder')
            : null;
        $sortOrder = array_key_exists('sort_order', $body)
            ? RequestValidator::optionalInt($body, 'sort_order', 0, 100000)
            : null;
        $isActive = array_key_exists('is_active', $body)
            ? RequestValidator::requireBool($body, 'is_active')
            : null;

        if (
            $fullName === null
            && $position === null
            && !$updateBio
            && !$updatePhotoUrl
            && $isFounder === null
            && $sortOrder === null
            && $isActive === null
        ) {
            throw new DomainValidationException(
                'Validation failed.',
                ['payload' => 'At least one updatable field must be provided.'],
            );
        }

        return new UpdateTeamMemberRequestDTO(
            dependency_slug: $dependencySlug,
            id: $id,
            full_name: $fullName,
            position: $position,
            update_bio: $updateBio,
            bio: $bio,
            update_photo_url: $updatePhotoUrl,
            photo_url: $photoUrl,
            is_founder: $isFounder,
            sort_order: $sortOrder,
            is_active: $isActive,
        );
    }
}
