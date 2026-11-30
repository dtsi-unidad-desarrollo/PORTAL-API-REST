<?php

declare(strict_types=1);

namespace App\Downloads\Interfaces\Requests;

use App\Downloads\Application\DTOs\CreateDownloadRequestDTO;
use App\Shared\Domain\Exceptions\DomainValidationException;
use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Requests\RequestValidator;

final class CreateDownloadRequest
{
    public static function fromHttpRequest(Request $request): CreateDownloadRequestDTO
    {
        $dependencySlug = RequestValidator::requireValidSlug($request, 'slug', 'slug', 100);
        $body = $request->getParsedBody();

        $fileFormat = strtolower(RequestValidator::requireNonEmptyString($body, 'file_format', 30));
        if (preg_match('/^[a-z0-9]+$/', $fileFormat) !== 1) {
            throw new DomainValidationException(
                'Validation failed.',
                ['file_format' => 'Must be 1 to 30 lowercase alphanumeric characters.'],
            );
        }

        return new CreateDownloadRequestDTO(
            dependency_slug: $dependencySlug,
            title: RequestValidator::requireNonEmptyString($body, 'title', 255),
            description: RequestValidator::optionalString($body, 'description', 10000),
            file_url: RequestValidator::requireUrlOrPath($body, 'file_url', 1000),
            file_format: $fileFormat,
            file_size_bytes: RequestValidator::optionalInt($body, 'file_size_bytes', 0, 2147483647, 0) ?? 0,
            sort_order: RequestValidator::optionalInt($body, 'sort_order', 0, 100000, 0) ?? 0,
            is_active: RequestValidator::requireBool($body, 'is_active', true),
        );
    }
}
