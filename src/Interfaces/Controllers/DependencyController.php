<?php

declare(strict_types=1);

namespace App\Interfaces\Controllers;

use App\Application\UseCases\GetDependencyBySlug;
use App\Interfaces\Http\Request;
use App\Interfaces\Http\Response;
use App\Interfaces\Presenters\JsonPresenter;
use App\Interfaces\Requests\GetDependencyBySlugRequest;

final readonly class DependencyController
{
    public function __construct(
        private GetDependencyBySlug $getDependencyBySlug,
        private JsonPresenter $presenter,
    ) {
    }

    public function showBySlug(Request $request): Response
    {
        $requestDto = GetDependencyBySlugRequest::fromHttpRequest($request);
        $dependencyDto = $this->getDependencyBySlug->execute($requestDto);

        return $this->presenter->success(
            data: $dependencyDto->toArray(),
            message: 'Dependency retrieved successfully.',
            statusCode: 200,
            meta: [
                'resource' => 'dependencies',
                'slug' => $dependencyDto->slug,
            ],
        );
    }
}
