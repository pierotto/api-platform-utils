<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Parser;

use Symfony\Component\Uid\Ulid;
use Symfony\Component\Uid\Uuid;

/**
 * Turns one raw value into a typed one, or answers null when the value does not have that shape.
 *
 * @internal
 */
final class ValueParser
{
    public static function int(mixed $value): ?int
    {
        if (\is_int($value)) {
            return $value;
        }

        if (!\is_string($value) || 1 !== \preg_match('/^(-?)0*(\d+)$/D', $value, $parts)) {
            return null;
        }

        $number = '0' === $parts[2] ? '0' : $parts[1] . $parts[2];
        $int = (int) $number;

        return (string) $int === $number ? $int : null;
    }

    public static function positiveInt(mixed $value): ?int
    {
        $int = self::int($value);

        return null !== $int && $int > 0 ? $int : null;
    }

    public static function uuid(mixed $value): ?Uuid
    {
        if ($value instanceof Uuid) {
            return $value;
        }

        return \is_string($value) && Uuid::isValid($value) ? Uuid::fromString($value) : null;
    }

    public static function ulid(mixed $value): ?Ulid
    {
        if ($value instanceof Ulid) {
            return $value;
        }

        return \is_string($value) && Ulid::isValid($value) ? Ulid::fromString($value) : null;
    }

    private function __construct()
    {
    }
}
