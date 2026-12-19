<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\PHPStan\Fixture\Infrastructure\Api;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

final class Reader
{
    public function forbidden(array $uriVariables, array $context, Request $request, RequestStack $stack, ?Request $optional, ?RequestStack $optionalStack): array
    {
        return [
            $uriVariables['id'],
            $context['filters'],
            $context['filters']['id'] ?? null,
            $context['uri_variables'],
            isset($context['request']),
            $request->query,
            $optional?->query,
            $stack->getCurrentRequest(),
            $optionalStack?->getCurrentRequest(),
        ];
    }

    public function allowed(array $uriVariables, array $context, Request $request, RequestStack $stack, \stdClass $other, string $key): array
    {
        return [
            $uriVariables,
            $context['groups'],
            $context[$key],
            $other->query,
            $request->headers,
            $stack->getMainRequest(),
            $this->getCurrentRequest(),
        ];
    }

    private function getCurrentRequest(): array
    {
        return [];
    }
}
