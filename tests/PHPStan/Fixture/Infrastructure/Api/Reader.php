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
            $stack->getParentRequest(),
            $this->getCurrentRequest(),
        ];
    }

    public function destructured(array $uriVariables, array $context, array $other): void
    {
        ['id' => $id] = $uriVariables;
        ['filters' => $filters, 'groups' => $groups] = $context;
        ['request' => ['id' => $nested]] = $context;
        ['filters' => $allowed] = $other;
        ['groups' => $allowed] = $context;
        foreach ($uriVariables as $value) {
        }
        foreach ($context as $value) {
        }
        foreach ($other as $value) {
        }
    }

    public function written(array $uriVariables, array $context): array
    {
        $uriVariables['id'] = 5;
        $context['filters'] = [];
        $context['filters']['id'] = 5;
        unset($context['request'], $uriVariables['id'], $context['filters']['id']);

        return [$uriVariables, $context];
    }

    public function otherWays(Request $request, RequestStack $stack): array
    {
        return [$stack->getMainRequest(), $request->getQueryString()];
    }

    private function getCurrentRequest(): array
    {
        return [];
    }
}
