<?php

declare(strict_types=1);

namespace App\Downloads\Interfaces\Requests;

use App\Downloads\Application\DTOs\ListDownloadsRequestDTO;
use App\Shared\Domain\Exceptions\DomainValidationException;
use App\Shared\Interfaces\Http\Request;
use App\Shared\Interfaces\Requests\RequestValidator;

final class ListDownloadsRequest
{
    public static function fromHttpRequest(Request $request): ListDownloadsRequestDTO
    {
        $slug = RequestValidator::requireValidSlug($request, 'slug', 'slug', 100);
        $rawFormat = $request->getQueryParam('file_format');

        $fileFormat = null;
        if ($rawFormat !== null && $rawFormat !== '') {
            if (!is_string($rawFormat)) {
                throw new DomainValidationException(
                    'Validation failed.',
                    ['file_format' => 'Must be a valid alphanumeric format string.'],
                );
            }

            $trimmed = strtolower(trim($rawFormat));
            if ($trimmed !== '') {
                if (strlen($trimmed) > 30 || preg_match('/^[a-z0-9]+$/', $trimmed) !== 1) {
                    throw new DomainValidationException(
                        'Validation failed.',
                        ['file_format' => 'Must be 1 to 30 lowercase alphanumeric characters.'],
                    );
                }

                $fileFormat = $trimmed;
            }
        }

        return new ListDownloadsRequestDTO(
            dependency_slug: $slug,
            file_format: $fileFormat,
        );
    }
}
