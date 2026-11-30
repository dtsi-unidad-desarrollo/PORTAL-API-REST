<?php

declare(strict_types=1);

namespace App\Downloads\Interfaces\Requests;

use App\Downloads\Application\DTOs\UpdateDownloadRequestDTO;
use App\Shared\Domain\Exceptions\DomainValidationException;
use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Requests\RequestValidator;

final class UpdateDownloadRequest
{
    public static function fromHttpRequest(Request $request): UpdateDownloadRequestDTO
    {
        $dependencySlug = RequestValidator::requireValidSlug($request, 'slug', 'slug', 100);
        $id = RequestValidator::requireUuidParam($request, 'id', 'id');
        $body = $request->getParsedBody();

        $title = array_key_exists('title', $body)
            ? RequestValidator::requireNonEmptyString($body, 'title', 255)
            : null;
        $updateDescription = array_key_exists('description', $body);
        $description = $updateDescription ? RequestValidator::optionalString($body, 'description', 10000) : null;
        $fileUrl = array_key_exists('file_url', $body)
            ? RequestValidator::requireUrlOrPath($body, 'file_url', 1000)
            : null;

        $fileFormat = null;
        if (array_key_exists('file_format', $body)) {
            $fileFormat = strtolower(RequestValidator::requireNonEmptyString($body, 'file_format', 30));
            if (preg_match('/^[a-z0-9]+$/', $fileFormat) !== 1) {
                throw new DomainValidationException(
                    'Validation failed.',
                    ['file_format' => 'Must be 1 to 30 lowercase alphanumeric characters.'],
                );
            }
        }

        $fileSizeBytes = array_key_exists('file_size_bytes', $body)
            ? RequestValidator::optionalInt($body, 'file_size_bytes', 0, 2147483647)
            : null;
        $sortOrder = array_key_exists('sort_order', $body)
            ? RequestValidator::optionalInt($body, 'sort_order', 0, 100000)
            : null;
        $isActive = array_key_exists('is_active', $body)
            ? RequestValidator::requireBool($body, 'is_active')
            : null;

        if (
            $title === null
            && !$updateDescription
            && $fileUrl === null
            && $fileFormat === null
            && $fileSizeBytes === null
            && $sortOrder === null
            && $isActive === null
        ) {
            throw new DomainValidationException(
                'Validation failed.',
                ['payload' => 'At least one updatable field must be provided.'],
            );
        }

        return new UpdateDownloadRequestDTO(
            dependency_slug: $dependencySlug,
            id: $id,
            title: $title,
            update_description: $updateDescription,
            description: $description,
            file_url: $fileUrl,
            file_format: $fileFormat,
            file_size_bytes: $fileSizeBytes,
            sort_order: $sortOrder,
            is_active: $isActive,
        );
    }
}
