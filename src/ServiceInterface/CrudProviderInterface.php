<?php

declare(strict_types=1);

namespace App\Cruding\ServiceInterface;

use App\Cruding\Dto\CrudRequest;
use App\Cruding\Value\CrudContract;

/**
 * Producer-side provider for resource-bound surface routes.
 *
 * Implementations are located by class-nameEntity convention from the parsed route
 * tokens. They must return the neutral Cruding surface contract and must not
 * render Twig, return Symfony Response, or build JsonResponse manually.
 */
interface CrudProviderInterface
{
    public function provide(CrudRequest $request): CrudContract;
}
