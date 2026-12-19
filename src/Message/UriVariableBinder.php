<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Message;

use Pierotto\ApiPlatformUtils\Exception\InvalidParameterException;
use Pierotto\ApiPlatformUtils\Parser\ValueParser;

/**
 * Writes URI variables onto the public properties of the same name. The only place that writes a
 * property by its name.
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
            if ($property->isStatic() || !$property->isPublic()) {
                continue;
            }

            if ($property->isReadOnly()) {
                self::assertAlreadyBound($message, $property, $value);

                continue;
            }

            // An entity guards its id this way; it is loaded by that id, not given it.
            if ($property->isPrivateSet() || $property->isProtectedSet()) {
                continue;
            }

            $property->setValue($message, self::cast($property, $value));
        }
    }

    private static function cast(\ReflectionProperty $property, mixed $value): mixed
    {
        $type = $property->getType();
        $typeName = $type instanceof \ReflectionNamedType ? $type->getName() : null;

        if (\is_object($value) && null !== $typeName && \is_a($value, $typeName)) {
            return $value;
        }

        if ('int' === $typeName) {
            return ValueParser::int($value) ?? throw InvalidParameterException::invalid($property->getName());
        }

        return \is_scalar($value) || $value instanceof \Stringable
            ? (string) $value
            : throw InvalidParameterException::invalid($property->getName());
    }

    /**
     * A readonly property cannot take the value from the URL, and staying silent would leave the
     * message with none, or with the one from the request body.
     */
    private static function assertAlreadyBound(object $message, \ReflectionProperty $property, mixed $value): void
    {
        if ($property->isInitialized($message) && $property->getValue($message) === self::cast($property, $value)) {
            return;
        }

        throw new \LogicException(\sprintf('Property %s::$%s is named after a URI variable, so it must not be readonly.', $message::class, $property->getName()));
    }

    private function __construct()
    {
    }
}
