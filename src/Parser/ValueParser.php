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

    /**
     * Invalid UTF-8 and a null byte are refused: a database or a JSON response would fail on them.
     *
     * @return non-empty-string|null
     */
    public static function text(mixed $value): ?string
    {
        if (\is_int($value) || \is_float($value) || $value instanceof \Stringable) {
            $value = (string) $value;
        }

        return \is_string($value) && '' !== $value && !\str_contains($value, "\0") && 1 === \preg_match('//u', $value) ? $value : null;
    }

    public static function float(mixed $value): ?float
    {
        $text = self::text($value);
        if (null === $text || 1 !== \preg_match('/^-?\d+(\.\d+)?([eE][+-]?\d+)?$/D', $text)) {
            return null;
        }

        $float = (float) $text;

        return \is_finite($float) ? $float : null;
    }

    public static function bool(mixed $value): ?bool
    {
        return \is_scalar($value) ? \filter_var($value, \FILTER_VALIDATE_BOOL, \FILTER_NULL_ON_FAILURE) : null;
    }

    /**
     * @template T of \BackedEnum
     *
     * @param class-string<T> $enum
     *
     * @return T|null
     */
    public static function enum(mixed $value, string $enum): ?\BackedEnum
    {
        $text = self::text($value);

        return \array_find($enum::cases(), static fn (\BackedEnum $case): bool => (string) $case->value === $text);
    }

    private function __construct()
    {
    }
}
