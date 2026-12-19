<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Exception;

/**
 * For a query extension that narrows a resource to what the caller may read: an operation it does
 * not know has had its access decided by nobody. Thrown rather than answered with an empty result,
 * because an empty listing can sit unnoticed for weeks and a 500 reaches the log the same day.
 */
final class UnscopedOperationException extends \LogicException
{
    public static function create(string $resourceClass, ?string $operationName): self
    {
        return new self(\sprintf('Nothing decides who may read operation %s on %s. Add it to the extension that scopes the resource.', $operationName ?? '(unnamed)', $resourceClass));
    }

    public static function missingUriVariable(string $resourceClass, ?string $operationName, string $uriVariable): self
    {
        return new self(\sprintf('Operation %s on %s is scoped by {%s}, but that URI variable did not arrive. Check the uriVariables of the operation.', $operationName ?? '(unnamed)', $resourceClass, $uriVariable));
    }
}
