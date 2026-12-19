<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Parser;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Pierotto\ApiPlatformUtils\Exception\InvalidParameterException;
use Pierotto\ApiPlatformUtils\Parser\QueryParser;
use Symfony\Component\Uid\Ulid;
use Symfony\Component\Uid\Uuid;

final class QueryParserTest extends TestCase
{
    private const string UUID = '0190b5a4-7c1e-7d3a-9f00-1234567890ab';
    private const string ULID = '01ARZ3NDEKTSV4RRFFQ69G5FAV';

    public function testAStringArrayIsReadAsItWasSent(): void
    {
        $query = new QueryParser(['urls' => [' b,c ', 'a', 'b,c'], 'empty' => [], 'blank' => '', 'filter' => ['urls' => ['a']]]);

        self::assertSame(['b,c', 'a', 'b,c'], $query->getStringArray('urls'));
        self::assertSame(['b,c', 'a', 'b,c'], $query->getStringArrayOrNull('urls[]'));
        self::assertSame(['a'], $query->getStringArray('filter[urls][]'));
        foreach (['missing', 'missing[]', 'empty', 'blank'] as $key) {
            self::assertNull($query->getStringArrayOrNull($key));
        }

        $this->expectException(InvalidParameterException::class);
        $query->getStringArray('missing[]');
    }

    #[DataProvider('provideInvalidStringArrays')]
    public function testAnInvalidStringArrayIsRefused(mixed $value): void
    {
        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage('Parameter "urls[]" has an invalid value.');

        new QueryParser(['urls' => $value])->getStringArrayOrNull('urls[]');
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function provideInvalidStringArrays(): iterable
    {
        yield 'text' => ['a'];
        yield 'empty item' => [['a', '']];
        yield 'blank item' => [['a', ' ']];
        yield 'null byte' => [["a\0"]];
        yield 'invalid UTF-8' => [["\xFF"]];
        yield 'nested array' => [[['a']]];
        yield 'named key' => [['a' => 'b']];
    }

    /**
     * @param \Closure(QueryParser): mixed $required
     * @param \Closure(QueryParser): mixed $optional
     */
    #[DataProvider('provideValid')]
    public function testAValidValueIsReadByBothGetters(\Closure $required, \Closure $optional, mixed $value, mixed $expected): void
    {
        $query = new QueryParser(['key' => $value]);

        self::assertEquals($expected, $required($query));
        self::assertEquals($expected, $optional($query));
        self::assertSame(\get_debug_type($expected), \get_debug_type($required($query)));
    }

    /**
     * @return iterable<string, array{\Closure(QueryParser): mixed, \Closure(QueryParser): mixed, mixed, mixed}>
     */
    public static function provideValid(): iterable
    {
        $values = [
            'id' => [['5', 5], ['007', 7], [' 5 ', 5], [5, 5]],
            'ids' => [['5', [5]], ['5,6', [5, 6]], ['5, 6', [5, 6]], ['5,5', [5]]],
            'uuid' => [[self::UUID, Uuid::fromString(self::UUID)]],
            'ulid' => [[self::ULID, Ulid::fromString(self::ULID)]],
            'string' => [['a', 'a'], [' a b ', 'a b'], ['0', '0'], ['a,b', 'a,b'], [5, '5']],
            'strings' => [['a', ['a']], ['a, b,a', ['a', 'b']], ['0', ['0']]],
            'int' => [['5', 5], ['0', 0], ['-0', 0], ['-5', -5], ['-007', -7], [(string) \PHP_INT_MAX, \PHP_INT_MAX], [(string) \PHP_INT_MIN, \PHP_INT_MIN]],
            'float' => [['5', 5.0], ['0', 0.0], ['-5.25', -5.25], ['1e-7', 1e-7], [5.5, 5.5]],
            'decimal' => [['5', '5'], ['0', '0'], ['-5.250', '-5.250'], ['123456789012345678901234567890.12', '123456789012345678901234567890.12']],
            'bool' => [['1', true], ['true', true], ['0', false], ['false', false], [true, true], [false, false]],
            'date' => [['2024-02-29', new \DateTimeImmutable('2024-02-29 00:00:00')]],
            'month' => [['2024-12', '2024-12']],
            'enum' => [['red', Color::Red]],
            'intEnum' => [['2', Priority::High], [2, Priority::High]],
            'enums' => [['red', [Color::Red]], ['red,blue,red', [Color::Red, Color::Blue]]],
            'intEnums' => [['1,2', [Priority::Low, Priority::High]]],
        ];

        foreach (self::getters() as $name => [$required, $optional]) {
            foreach ($values[$name] as [$value, $expected]) {
                yield \sprintf('%s: %s', $name, \var_export($value, true)) => [$required, $optional, $value, $expected];
            }
        }
    }

    /**
     * @param \Closure(QueryParser): mixed $required
     * @param \Closure(QueryParser): mixed $optional
     */
    #[DataProvider('provideGetters')]
    public function testAMissingOrEmptyValue(\Closure $required, \Closure $optional): void
    {
        foreach ([[], ['key' => null], ['key' => ''], ['key' => ' ']] as $values) {
            $query = new QueryParser($values);

            self::assertFalse($query->has('key'));
            self::assertNull($optional($query));
            $this->assertRefused('Parameter "key" is required.', static fn (): mixed => $required($query));
        }
    }

    /**
     * @return iterable<string, array{\Closure(QueryParser): mixed, \Closure(QueryParser): mixed}>
     */
    public static function provideGetters(): iterable
    {
        return self::getters();
    }

    /**
     * @param \Closure(QueryParser): mixed $required
     * @param \Closure(QueryParser): mixed $optional
     */
    #[DataProvider('provideInvalid')]
    public function testAnInvalidValueIsNeverDropped(\Closure $required, \Closure $optional, mixed $value): void
    {
        $query = new QueryParser(['key' => $value]);

        self::assertTrue($query->has('key'));
        $this->assertRefused('Parameter "key" has an invalid value.', static fn (): mixed => $required($query));
        $this->assertRefused('Parameter "key" has an invalid value.', static fn (): mixed => $optional($query));
    }

    /**
     * @return iterable<string, array{\Closure(QueryParser): mixed, \Closure(QueryParser): mixed, mixed}>
     */
    public static function provideInvalid(): iterable
    {
        $overflow = \PHP_INT_MAX . '0';
        $values = [
            'id' => ['abc', '5abc', '0', '-5', '5.5', '5,6', '+5', $overflow],
            'ids' => ['abc', '5,abc', '5,,6', '5,', ',5', '5,0', '5,-6', '5,' . $overflow],
            'uuid' => ['abc', self::ULID, self::UUID . 'a', '0'],
            'ulid' => ['abc', self::UUID, self::ULID . 'A', '0'],
            'string' => [],
            'strings' => ['a,,b', 'a,', ','],
            'int' => ['abc', '5abc', '5.5', '1e3', '--5', '0x1A', $overflow, '-' . $overflow],
            'float' => ['abc', '5,5', '.5', 'INF', 'NAN', '1e999', '-1e999'],
            'decimal' => ['abc', '5,5', '1e3', '5.', '.5'],
            'bool' => ['abc', '2', '-1'],
            'date' => ['abc', '2024-13-99', '2023-02-29', '0000-01-01', '2024-1-1', '2024-01-01T10:00:00', '1.1.2024', '0'],
            'month' => ['abc', '2024-13', '2024-00', '2024-1', '2024-01-01'],
            'enum' => ['green', 'RED', 'red,blue', '0'],
            'intEnum' => ['3', '-1', 'abc', '01', '1.0'],
            'enums' => ['green', 'red,green', 'red,', 'red,,blue'],
            'intEnums' => ['1,3', '1,'],
        ];

        foreach (self::getters() as $name => [$required, $optional]) {
            foreach ([...$values[$name], ['5'], ['red'], [''], ['a' => 'b']] as $value) {
                yield \sprintf('%s: %s', $name, \json_encode($value)) => [$required, $optional, $value];
            }
        }
    }

    #[DataProvider('provideBrokenText')]
    public function testBrokenTextIsRefusedByEveryTextGetter(string $value): void
    {
        $query = new QueryParser(['key' => $value]);

        foreach (['getString', 'getStringOrNull', 'getStrings', 'getStringsOrNull'] as $getter) {
            $this->assertRefused('Parameter "key" has an invalid value.', static fn (): mixed => $query->{$getter}('key'));
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideBrokenText(): iterable
    {
        yield 'not UTF-8' => ["a\xFF"];
        yield 'null byte inside' => ["a\0b"];
        yield 'null byte at the end' => ["a\0"];
        yield 'null byte alone' => ["\0"];
        yield 'in a list' => ["a,\0"];
    }

    public function testTheExceptionSaysWhichParameterAndNoValue(): void
    {
        try {
            new QueryParser(['key' => 'secret'])->getInt('key');
            self::fail('The value must be refused.');
        } catch (InvalidParameterException $exception) {
            self::assertSame('key', $exception->parameter);
            self::assertSame(400, $exception->getStatusCode());
            self::assertStringNotContainsString('secret', $exception->getMessage());
        }
    }

    /**
     * @param array{string, \SortDirection} $expected
     */
    #[DataProvider('provideSorts')]
    public function testSort(mixed $order, array $expected): void
    {
        $query = new QueryParser(['order' => $order]);

        self::assertSame($expected, $query->getSort('order', ['name' => 'b.name', 'date' => 'b.createdAt'], 'b.id'));
    }

    /**
     * @return iterable<string, array{mixed, array{string, \SortDirection}}>
     */
    public static function provideSorts(): iterable
    {
        $default = ['b.id', \SortDirection::Descending];

        yield 'missing' => [null, $default];
        yield 'empty' => ['', $default];
        yield 'ascending' => [['name' => 'asc'], ['b.name', \SortDirection::Ascending]];
        yield 'descending, any case' => [['date' => 'DESC'], ['b.createdAt', \SortDirection::Descending]];
        yield 'unknown column' => [['password' => 'asc'], $default];
        yield 'unknown column with any direction' => [['password' => 'x'], $default];
        yield 'first known column' => [['password' => 'asc', 'date' => 'asc', 'name' => 'asc'], ['b.createdAt', \SortDirection::Ascending]];
        yield 'empty direction' => [['name' => ''], $default];
        yield 'blank direction' => [['name' => ' '], $default];
        yield 'empty direction before another column' => [['name' => '', 'date' => 'asc'], ['b.createdAt', \SortDirection::Ascending]];
        yield 'list instead of a map' => [['asc'], $default];
    }

    public function testSortKeepsTheGivenDefaultDirection(): void
    {
        self::assertSame(['id', \SortDirection::Ascending], new QueryParser([])->getSort('order', [], 'id', \SortDirection::Ascending));
    }

    #[DataProvider('provideInvalidSorts')]
    public function testAnInvalidSortIsRefused(mixed $order): void
    {
        $this->assertRefused(
            'Parameter "order" has an invalid value.',
            static fn (): mixed => new QueryParser(['order' => $order])->getSort('order', ['name' => 'name'], 'id'),
        );
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function provideInvalidSorts(): iterable
    {
        yield 'text' => ['name'];
        yield 'direction' => [['name' => 'up']];
        yield 'direction as an array' => [['name' => ['asc']]];
    }

    /**
     * @param \Closure(): mixed $read
     */
    private function assertRefused(string $message, \Closure $read): void
    {
        try {
            $result = $read();
        } catch (InvalidParameterException $exception) {
            self::assertSame($message, $exception->getMessage());

            return;
        }

        self::fail(\sprintf('Expected "%s", got %s.', $message, \var_export($result, true)));
    }

    /**
     * @return array<string, array{\Closure(QueryParser): mixed, \Closure(QueryParser): mixed}>
     */
    private static function getters(): array
    {
        return [
            'id' => [static fn (QueryParser $q): mixed => $q->getId('key'), static fn (QueryParser $q): mixed => $q->getIdOrNull('key')],
            'ids' => [static fn (QueryParser $q): mixed => $q->getIds('key'), static fn (QueryParser $q): mixed => $q->getIdsOrNull('key')],
            'uuid' => [static fn (QueryParser $q): mixed => $q->getUuid('key'), static fn (QueryParser $q): mixed => $q->getUuidOrNull('key')],
            'ulid' => [static fn (QueryParser $q): mixed => $q->getUlid('key'), static fn (QueryParser $q): mixed => $q->getUlidOrNull('key')],
            'string' => [static fn (QueryParser $q): mixed => $q->getString('key'), static fn (QueryParser $q): mixed => $q->getStringOrNull('key')],
            'strings' => [static fn (QueryParser $q): mixed => $q->getStrings('key'), static fn (QueryParser $q): mixed => $q->getStringsOrNull('key')],
            'int' => [static fn (QueryParser $q): mixed => $q->getInt('key'), static fn (QueryParser $q): mixed => $q->getIntOrNull('key')],
            'float' => [static fn (QueryParser $q): mixed => $q->getFloat('key'), static fn (QueryParser $q): mixed => $q->getFloatOrNull('key')],
            'decimal' => [static fn (QueryParser $q): mixed => $q->getDecimal('key'), static fn (QueryParser $q): mixed => $q->getDecimalOrNull('key')],
            'bool' => [static fn (QueryParser $q): mixed => $q->getBool('key'), static fn (QueryParser $q): mixed => $q->getBoolOrNull('key')],
            'date' => [static fn (QueryParser $q): mixed => $q->getDate('key'), static fn (QueryParser $q): mixed => $q->getDateOrNull('key')],
            'month' => [static fn (QueryParser $q): mixed => $q->getMonth('key'), static fn (QueryParser $q): mixed => $q->getMonthOrNull('key')],
            'enum' => [static fn (QueryParser $q): mixed => $q->getEnum('key', Color::class), static fn (QueryParser $q): mixed => $q->getEnumOrNull('key', Color::class)],
            'intEnum' => [static fn (QueryParser $q): mixed => $q->getEnum('key', Priority::class), static fn (QueryParser $q): mixed => $q->getEnumOrNull('key', Priority::class)],
            'enums' => [static fn (QueryParser $q): mixed => $q->getEnums('key', Color::class), static fn (QueryParser $q): mixed => $q->getEnumsOrNull('key', Color::class)],
            'intEnums' => [static fn (QueryParser $q): mixed => $q->getEnums('key', Priority::class), static fn (QueryParser $q): mixed => $q->getEnumsOrNull('key', Priority::class)],
        ];
    }
}
