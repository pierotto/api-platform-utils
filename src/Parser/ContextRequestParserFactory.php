<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Parser;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * The request behind a provider or a processor, for its locale, cookies or client IP. Its query
 * belongs to {@see QueryParserFactory}.
 */
final readonly class ContextRequestParserFactory
{
    public function __construct(
        private RequestStack $requestStack,
    ) {
    }

    /**
     * @param array<array-key, mixed> $context
     */
    public function createFromContext(array $context): Request
    {
        $request = $context['request'] ?? $this->requestStack->getCurrentRequest();

        return $request instanceof Request ? $request : throw new \LogicException('There is no request in the context.');
    }
}
