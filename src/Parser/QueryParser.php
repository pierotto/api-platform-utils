<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Parser;

use Pierotto\ApiPlatformUtils\Exception\InvalidParameterException;
use Pierotto\ApiPlatformUtils\Exception\UndeclaredQueryParameterException;
use Symfony\Component\Uid\Ulid;
use Symfony\Component\Uid\Uuid;

/**
 * Reads typed values from a query string. An empty value counts as a missing one, and a value of
 * the wrong shape is always refused, even by an `OrNull` getter: dropping it would take the filter
 * away and answer with more data than the client asked for.
 */
final readonly class QueryParser
{
    /**
     * @internal created by {@see QueryParserFactory}
     *
     * @param array<array-key, mixed> $values
     * @param array<array-key, true> $lists keys whose value may be an array of items
     * @param array<array-key, true>|null $declared the only keys that may be read, null for any
     */
    public function __construct(
        private array $values,
        private array $lists = [],
        private ?array $declared = null,
        private ?string $operationName = null,
    ) {
    }

    /**
     * Whether the client sent a value, valid or not.
     */
    public function has(string $key): bool
    {
        return null !== $this->read($key);
    }

    public function getId(string $key): int
    {
        return $this->getIdOrNull($key) ?? throw InvalidParameterException::missing($key);
    }

    public function getIdOrNull(string $key): ?int
    {
        return $this->parse($key, ValueParser::positiveInt(...));
    }

    /**
     * @return non-empty-list<int>
     */
    public function getIds(string $key): array
    {
        return $this->getIdsOrNull($key) ?? throw InvalidParameterException::missing($key);
    }

    /**
     * @return non-empty-list<int>|null
     */
    public function getIdsOrNull(string $key): ?array
    {
        return $this->parseList($key, ValueParser::positiveInt(...));
    }

    public function getUuid(string $key): Uuid
    {
        return $this->getUuidOrNull($key) ?? throw InvalidParameterException::missing($key);
    }

    public function getUuidOrNull(string $key): ?Uuid
    {
        return $this->parse($key, ValueParser::uuid(...));
    }

    public function getUlid(string $key): Ulid
    {
        return $this->getUlidOrNull($key) ?? throw InvalidParameterException::missing($key);
    }

    public function getUlidOrNull(string $key): ?Ulid
    {
        return $this->parse($key, ValueParser::ulid(...));
    }

    /**
     * Trimmed; a blank one counts as missing.
     *
     * @return non-empty-string
     */
    public function getString(string $key): string
    {
        return $this->getStringOrNull($key) ?? throw InvalidParameterException::missing($key);
    }

    /**
     * @return non-empty-string|null
     */
    public function getStringOrNull(string $key): ?string
    {
        return $this->parse($key, ValueParser::text(...));
    }

    /**
     * @return non-empty-list<non-empty-string>
     */
    public function getStrings(string $key): array
    {
        return $this->getStringsOrNull($key) ?? throw InvalidParameterException::missing($key);
    }

    /**
     * @return non-empty-list<non-empty-string>|null
     */
    public function getStringsOrNull(string $key): ?array
    {
        return $this->parseList($key, ValueParser::text(...));
    }

    /**
     * An array in the query (`urls[]=…`), read as it was sent: the order and the repeated items stay
     * and a comma splits nothing. Plain text is refused.
     *
     * @return non-empty-list<non-empty-string>
     */
    public function getStringArray(string $key): array
    {
        return $this->getStringArrayOrNull($key) ?? throw InvalidParameterException::missing($key);
    }

    /**
     * @return non-empty-list<non-empty-string>|null
     */
    public function getStringArrayOrNull(string $key): ?array
    {
        return $this->parse($key, static function (mixed $value): ?array {
            if (!\is_array($value) || !\array_is_list($value)) {
                return null;
            }

            $items = [];
            foreach ($value as $item) {
                $item = ValueParser::text(self::trim($item));
                if (null === $item) {
                    return null;
                }
                $items[] = $item;
            }

            return [] === $items ? null : $items;
        });
    }

    public function getInt(string $key): int
    {
        return $this->getIntOrNull($key) ?? throw InvalidParameterException::missing($key);
    }

    public function getIntOrNull(string $key): ?int
    {
        return $this->parse($key, ValueParser::int(...));
    }

    public function getFloat(string $key): float
    {
        return $this->getFloatOrNull($key) ?? throw InvalidParameterException::missing($key);
    }

    public function getFloatOrNull(string $key): ?float
    {
        return $this->parse($key, ValueParser::float(...));
    }

    /**
     * Kept as a string, so that no precision is lost on the way to the database.
     *
     * @return numeric-string
     */
    public function getDecimal(string $key): string
    {
        return $this->getDecimalOrNull($key) ?? throw InvalidParameterException::missing($key);
    }

    /**
     * @return numeric-string|null
     */
    public function getDecimalOrNull(string $key): ?string
    {
        return $this->parse($key, static function (mixed $value): ?string {
            $text = ValueParser::text($value);

            return null !== $text && \is_numeric($text) && 1 === \preg_match('/^-?\d+(\.\d+)?$/D', $text) ? $text : null;
        });
    }

    public function getBool(string $key): bool
    {
        return $this->getBoolOrNull($key) ?? throw InvalidParameterException::missing($key);
    }

    /**
     * Understands what `InputBag::getBoolean()` does: 1/0, true/false, on/off and yes/no.
     */
    public function getBoolOrNull(string $key): ?bool
    {
        return $this->parse($key, ValueParser::bool(...));
    }

    /**
     * A day as `YYYY-MM-DD`, at midnight in the default time zone.
     */
    public function getDate(string $key): \DateTimeImmutable
    {
        return $this->getDateOrNull($key) ?? throw InvalidParameterException::missing($key);
    }

    public function getDateOrNull(string $key): ?\DateTimeImmutable
    {
        return $this->parse($key, static function (mixed $value): ?\DateTimeImmutable {
            if (!\is_string($value) || 1 !== \preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $parts)
                || !\checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
                return null;
            }

            return new \DateTimeImmutable($value . ' 00:00:00');
        });
    }

    /**
     * A month as `YYYY-MM`.
     */
    public function getMonth(string $key): string
    {
        return $this->getMonthOrNull($key) ?? throw InvalidParameterException::missing($key);
    }

    public function getMonthOrNull(string $key): ?string
    {
        return $this->parse($key, static fn (mixed $value): ?string => \is_string($value)
            && 1 === \preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $value) ? $value : null);
    }

    /**
     * @template T of \BackedEnum
     *
     * @param class-string<T> $enum
     *
     * @return T
     */
    public function getEnum(string $key, string $enum): \BackedEnum
    {
        return $this->getEnumOrNull($key, $enum) ?? throw InvalidParameterException::missing($key);
    }

    /**
     * @template T of \BackedEnum
     *
     * @param class-string<T> $enum
     *
     * @return T|null
     */
    public function getEnumOrNull(string $key, string $enum): ?\BackedEnum
    {
        return $this->parse($key, static fn (mixed $value): ?\BackedEnum => ValueParser::enum($value, $enum));
    }

    /**
     * @template T of \BackedEnum
     *
     * @param class-string<T> $enum
     *
     * @return non-empty-list<T>
     */
    public function getEnums(string $key, string $enum): array
    {
        return $this->getEnumsOrNull($key, $enum) ?? throw InvalidParameterException::missing($key);
    }

    /**
     * @template T of \BackedEnum
     *
     * @param class-string<T> $enum
     *
     * @return non-empty-list<T>|null
     */
    public function getEnumsOrNull(string $key, string $enum): ?array
    {
        return $this->parseList($key, static fn (mixed $value): ?\BackedEnum => ValueParser::enum($value, $enum));
    }

    /**
     * Resolves `order[<column>]=asc|desc` against the columns that may be sorted by. An unknown
     * column falls back to the default: the order does not change which rows come back. Sorts by
     * one column, the first one in the query that it knows.
     *
     * @param array<string, string> $sortable the name in the query => the column to sort by
     *
     * @return array{string, \SortDirection}
     */
    public function getSort(string $key, array $sortable, string $default, \SortDirection $defaultDirection = \SortDirection::Descending): array
    {
        $order = $this->read($key) ?? [];
        if (!\is_array($order)) {
            throw InvalidParameterException::invalid($key);
        }

        foreach ($order as $name => $direction) {
            $column = $sortable[$name] ?? null;
            $direction = self::trim($direction);
            if (null === $column || null === $direction || '' === $direction) {
                continue;
            }

            return [$column, match (\is_string($direction) ? \strtolower($direction) : null) {
                'asc' => \SortDirection::Ascending,
                'desc' => \SortDirection::Descending,
                default => throw InvalidParameterException::invalid($key),
            }];
        }

        return [$default, $defaultDirection];
    }

    /**
     * @template T
     *
     * @param \Closure(mixed): (T|null) $parser answers null for a value of the wrong shape
     *
     * @return T|null
     */
    private function parse(string $key, \Closure $parser): mixed
    {
        $value = $this->read($key);

        return null === $value ? null : $parser($value) ?? throw InvalidParameterException::invalid($key);
    }

    /**
     * @template T
     *
     * @param \Closure(mixed): (T|null) $parser answers null for a value of the wrong shape
     *
     * @return non-empty-list<T>|null
     */
    private function parseList(string $key, \Closure $parser): ?array
    {
        $value = $this->read($key);
        if (null === $value) {
            return null;
        }

        if (\is_array($value) && !isset($this->lists[$key])) {
            throw InvalidParameterException::invalid($key);
        }

        $items = [];
        foreach (\is_array($value) ? $value : \explode(',', ValueParser::text($value) ?? '') as $item) {
            $item = $parser(self::trim($item)) ?? throw InvalidParameterException::invalid($key);
            if (!\in_array($item, $items, true)) {
                $items[] = $item;
            }
        }

        return [] === $items ? null : $items;
    }

    private function read(string $key): mixed
    {
        if (null !== $this->declared && !isset($this->declared[$key])) {
            throw UndeclaredQueryParameterException::create($key, $this->operationName);
        }

        $value = self::trim($this->values[$key] ?? $this->readNested($key));

        return '' === $value || [] === $value ? null : $value;
    }

    /**
     * `date[after]` is the key `after` of the array `date`, and `urls[]` is the array `urls`.
     */
    private function readNested(string $key): mixed
    {
        if (\str_ends_with($key, '[]')) {
            $key = \substr($key, 0, -2);

            return $this->values[$key] ?? $this->readNested($key);
        }

        if (1 !== \preg_match('/^([^\[\]]+)((?:\[[^\[\]]+\])+)$/D', $key, $parts)) {
            return null;
        }

        $value = $this->values[$parts[1]] ?? null;
        foreach (\explode('][', \substr($parts[2], 1, -1)) as $name) {
            $value = \is_array($value) ? $value[$name] ?? null : null;
        }

        return $value;
    }

    /**
     * Unlike `trim()` alone, leaves a null byte in place to be refused.
     */
    private static function trim(mixed $value): mixed
    {
        return \is_string($value) ? \trim($value, " \t\n\r\v") : $value;
    }
}
