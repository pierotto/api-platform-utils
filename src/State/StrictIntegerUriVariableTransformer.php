<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\State;

use ApiPlatform\Metadata\UriVariableTransformerInterface;
use Pierotto\ApiPlatformUtils\Parser\ValueParser;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * API Platform casts the value with `(int)`, so `5abc` would name the record 5 and `abc` the
 * record 0. Anything but digits is refused, a sign included.
 *
 * Not an InvalidUriVariableException: with `use_symfony_listeners` API Platform swallows that one
 * for an operation with `read: false` and goes on without the id.
 *
 * @internal
 */
final readonly class StrictIntegerUriVariableTransformer implements UriVariableTransformerInterface
{
    /**
     * @param array<array-key, mixed> $types
     * @param array<array-key, mixed> $context
     */
    public function transform(mixed $value, array $types, array $context = []): int
    {
        $int = \is_string($value) && \ctype_digit($value) ? ValueParser::int($value) : null;

        return $int ?? throw new NotFoundHttpException('Invalid uri variables.');
    }

    /**
     * @param array<array-key, mixed> $types
     * @param array<array-key, mixed> $context
     */
    public function supportsTransformation(mixed $value, array $types, array $context = []): bool
    {
        return 'int' === ($types[0] ?? null) && \is_string($value);
    }
}
