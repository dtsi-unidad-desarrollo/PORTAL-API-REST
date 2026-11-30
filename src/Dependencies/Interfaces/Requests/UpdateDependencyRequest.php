<?php

declare(strict_types=1);

namespace App\Dependencies\Interfaces\Requests;

use App\Dependencies\Application\DTOs\UpdateDependencyRequestDTO;
use App\Shared\Domain\Exceptions\DomainValidationException;
use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Requests\RequestValidator;

final class UpdateDependencyRequest
{
    public static function fromHttpRequest(Request $request): UpdateDependencyRequestDTO
    {
        $targetSlug = RequestValidator::requireValidSlug($request, 'slug', 'slug', 100);
        $body = $request->getParsedBody();

        $slug = array_key_exists('slug', $body)
            ? RequestValidator::requireBodySlug($body, 'slug', 100)
            : null;
        $name = array_key_exists('name', $body)
            ? RequestValidator::requireNonEmptyString($body, 'name', 255)
            : null;
        $updateAcronym = array_key_exists('acronym', $body);
        $acronym = $updateAcronym ? RequestValidator::optionalString($body, 'acronym', 50) : null;
        $updateDescription = array_key_exists('description', $body);
        $description = $updateDescription ? RequestValidator::optionalString($body, 'description', 10000) : null;
        $isMain = array_key_exists('is_main', $body)
            ? RequestValidator::requireBool($body, 'is_main')
            : null;
        $isActive = array_key_exists('is_active', $body)
            ? RequestValidator::requireBool($body, 'is_active')
            : null;
        $theme = RequestValidator::optionalJsonObject($body, 'theme');
        $contactInfo = RequestValidator::optionalJsonObject($body, 'contact_info');

        if (
            $slug === null
            && $name === null
            && !$updateAcronym
            && !$updateDescription
            && $isMain === null
            && $isActive === null
            && $theme === null
            && $contactInfo === null
        ) {
            throw new DomainValidationException(
                'Validation failed.',
                ['payload' => 'At least one updatable field must be provided.'],
            );
        }

        return new UpdateDependencyRequestDTO(
            target_slug: $targetSlug,
            slug: $slug,
            name: $name,
            update_acronym: $updateAcronym,
            acronym: $acronym,
            update_description: $updateDescription,
            description: $description,
            is_main: $isMain,
            is_active: $isActive,
            theme: $theme,
            contact_info: $contactInfo,
        );
    }
}
