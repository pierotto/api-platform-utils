<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\State;

use ApiPlatform\Metadata\HttpOperation;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Lets a client send a write with no body at all where API Platform would answer 415 for the
 * missing `Content-Type`. Wraps content negotiation, which is what reads that header.
 *
 * @internal
 *
 * @implements ProviderInterface<object>
 */
final readonly class EmptyBodyProvider implements ProviderInterface
{
    /**
     * @param ProviderInterface<object> $inner
     */
    public function __construct(
        private ProviderInterface $inner,
    ) {
    }

    /**
     * @param array<string, mixed> $uriVariables
     * @param array<string, mixed> $context
     *
     * @return object|array<array-key, mixed>|null
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        $request = $context['request'] ?? null;
        if ($operation instanceof HttpOperation && $request instanceof Request) {
            $this->fillEmptyBody($operation, $request);
        }

        return $this->inner->provide($operation, $uriVariables, $context);
    }

    private function fillEmptyBody(HttpOperation $operation, Request $request): void
    {
        // Not a PUT: it replaces the whole record, so `{}` would erase whatever is not required.
        if (!\in_array($request->getMethod(), ['POST', 'PATCH'], true)
            || false === $operation->canDeserialize()
            || '' !== $request->getContent()) {
            return;
        }

        // PHP leaves the content of a multipart or a urlencoded form empty, so a Content-Type
        // that is not JSON means there may be a body after all.
        $contentType = $request->headers->get('Content-Type') ?? '';
        if ('' !== $contentType && !\str_contains($contentType, 'json')) {
            return;
        }

        if ('' === $contentType) {
            $contentType = $this->jsonMimeType($operation);
            if (null === $contentType) {
                return;
            }

            $request->headers->set('Content-Type', $contentType);
        }

        // The content has no setter, and Request::initialize() would drop headers and attributes
        // set since the request was created.
        \Closure::bind(static function () use ($request): void {
            $request->content = '{}';
        }, null, Request::class)();
    }

    private function jsonMimeType(HttpOperation $operation): ?string
    {
        $formats = $operation->getInputFormats();

        foreach (\is_array($formats) ? $formats : [] as $mimeTypes) {
            foreach ((array) $mimeTypes as $mimeType) {
                if (\str_contains($mimeType, 'json')) {
                    return $mimeType;
                }
            }
        }

        return null;
    }
}
