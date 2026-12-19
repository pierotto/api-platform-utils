<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\PHPStan\Fixture\Elsewhere;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

final class PlainService
{
    public function read(array $uriVariables, array $context, Request $request, RequestStack $stack): array
    {
        return [$uriVariables['id'], $context['filters'], $request->query, $stack->getCurrentRequest()];
    }
}
