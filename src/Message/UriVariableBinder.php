<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Message;

use Pierotto\ApiPlatformUtils\Exception\InvalidParameterException;
use Pierotto\ApiPlatformUtils\Parser\ValueParser;
use Symfony\Component\Uid\Ulid;
use Symfony\Component\Uid\Uuid;

/**
 * Writes URI variables onto the public properties of a message of the same name. The only place
 * that writes a property by its name.
 *
 * @internal
 */
final class UriVariableBinder
{
    /**
     * @param array<array-key, mixed> $uriVariables
     */
    public static function bind(object $message, array $uriVariables): void
    {
        foreach ($uriVariables as $name => $value) {
            $name = (string) $name;
            if (!\property_exists($message, $name)) {
                continue;
            }

            $property = new \ReflectionProperty($message, $name);

            // Skipping it would leave the message with the value from the request body. It throws
            // before it looks at any value, so the mistake shows on the first call.
            if (!self::isWritable($property)) {
                throw new \LogicException(\sprintf('Property %s::$%s is named after a URI variable, so it must be public and writable.', $message::class, $name));
            }

            $property->setValue($message, self::convert($property, $value));
        }
    }

    private static function isWritable(\ReflectionProperty $property): bool
    {
        return $property->isPublic()
            && !$property->isStatic()
            && !$property->isReadOnly()
            && !$property->isPrivateSet()
            && !$property->isProtectedSet()
            && (!$property->isVirtual() || $property->hasHook(\PropertyHookType::Set));
    }

    private static function convert(\ReflectionProperty $property, mixed $value): mixed
    {
        $type = $property->getSettableType();
        $types = $type instanceof \ReflectionUnionType ? $type->getTypes() : [$type];
        $supported = false;

        foreach ($types as $candidate) {
            if (null !== $candidate && !$candidate instanceof \ReflectionNamedType) {
                continue;
            }

            $name = $candidate?->getName() ?? 'mixed';
            if (\is_object($value) && $value instanceof $name) {
                return $value;
            }

            $converter = self::converter($name);
            if (null === $converter) {
                continue;
            }

            $supported = true;
            $converted = $converter($value);
            if (null !== $converted) {
                return $converted;
            }
        }

        if (!$supported) {
            throw new \LogicException(\sprintf('Property %s::$%s is named after a URI variable, but a URI variable cannot be converted to its type %s.', $property->getDeclaringClass()->getName(), $property->getName(), $type ?? 'mixed'));
        }

        throw InvalidParameterException::invalid($property->getName());
    }

    /**
     * @return (\Closure(mixed): mixed)|null answers null for a malformed value
     */
    private static function converter(string $type): ?\Closure
    {
        return match (true) {
            'int' === $type => ValueParser::int(...),
            'string' === $type, 'mixed' === $type => ValueParser::text(...),
            'float' === $type => ValueParser::float(...),
            'bool' === $type => ValueParser::bool(...),
            \is_a($type, \BackedEnum::class, true) => static fn (mixed $value): ?\BackedEnum => ValueParser::enum($value, $type),
            \is_a($type, Uuid::class, true) => static function (mixed $value) use ($type): ?Uuid {
                $uuid = ValueParser::uuid($value);

                return $uuid instanceof $type ? $uuid : null;
            },
            \is_a($type, Ulid::class, true) => ValueParser::ulid(...),
            default => null,
        };
    }

    private function __construct()
    {
    }
}
