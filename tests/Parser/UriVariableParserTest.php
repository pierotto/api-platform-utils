<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Parser;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Pierotto\ApiPlatformUtils\Exception\InvalidParameterException;
use Pierotto\ApiPlatformUtils\Exception\MissingUriVariableException;
use Pierotto\ApiPlatformUtils\Parser\UriVariableParser;
use Pierotto\ApiPlatformUtils\Parser\UriVariableParserFactory;
use Symfony\Component\Uid\Ulid;
use Symfony\Component\Uid\Uuid;

final class UriVariableParserTest extends TestCase
{
    private const string UUID = '0190b5a4-7c1e-7d3a-9f00-1234567890ab';
    private const string ULID = '01ARZ3NDEKTSV4RRFFQ69G5FAV';

    #[DataProvider('provideValid')]
    public function testAValidValueIsReadByBothGetters(string $type, mixed $value, mixed $expected): void
    {
        $parser = new UriVariableParser(['id' => $value]);

        self::assertTrue($parser->has('id'));
        self::assertEquals($expected, self::read($parser, $type, false));
        self::assertEquals($expected, self::read($parser, $type, true));
    }

    /**
     * @return iterable<string, array{string, mixed, mixed}>
     */
    public static function provideValid(): iterable
    {
        yield 'int as text' => ['int', '5', 5];
        yield 'int' => ['int', 5, 5];
        yield 'string' => ['string', 'abc', 'abc'];
        yield 'string from an int' => ['string', 5, '5'];
        yield 'string from a Uuid' => ['string', Uuid::fromString(self::UUID), self::UUID];
        yield 'string from a Ulid' => ['string', Ulid::fromString(self::ULID), self::ULID];
        yield 'malformed id as a string is left to the repository' => ['string', 'not-a-uuid', 'not-a-uuid'];
        yield 'uuid as text' => ['uuid', self::UUID, Uuid::fromString(self::UUID)];
        yield 'uuid' => ['uuid', Uuid::fromString(self::UUID), Uuid::fromString(self::UUID)];
        yield 'ulid as text' => ['ulid', self::ULID, Ulid::fromString(self::ULID)];
        yield 'ulid' => ['ulid', Ulid::fromString(self::ULID), Ulid::fromString(self::ULID)];
    }

    #[DataProvider('provideInvalid')]
    public function testAnInvalidValueIsRefusedByBothGetters(string $type, mixed $value): void
    {
        $parser = new UriVariableParser(['id' => $value]);

        foreach ([false, true] as $optional) {
            try {
                $result = self::read($parser, $type, $optional);
                self::fail('Expected a refusal, got ' . \var_export($result, true));
            } catch (InvalidParameterException $exception) {
                self::assertSame('Parameter "id" has an invalid value.', $exception->getMessage());
            }
        }
    }

    /**
     * @return iterable<string, array{string, mixed}>
     */
    public static function provideInvalid(): iterable
    {
        foreach (['abc', '5abc', '0', '-5', '5.5', \PHP_INT_MAX . '0', 0, -5, ['5'], Uuid::fromString(self::UUID)] as $i => $value) {
            yield 'int #' . $i => ['int', $value];
        }
        yield 'string that is not UTF-8' => ['string', "\xFF"];
        yield 'string with a null byte' => ['string', "a\0"];
        yield 'string from an array' => ['string', ['a']];
        yield 'string from an object' => ['string', new \stdClass()];
        yield 'malformed uuid' => ['uuid', 'abc'];
        yield 'ulid as a uuid' => ['uuid', Ulid::fromString(self::ULID)];
        yield 'uuid from an array' => ['uuid', [self::UUID]];
        yield 'malformed ulid' => ['ulid', 'abc'];
        yield 'uuid as a ulid' => ['ulid', Uuid::fromString(self::UUID)];
        yield 'ulid from an array' => ['ulid', [self::ULID]];
    }

    #[DataProvider('provideTypes')]
    public function testAMissingOrEmptyValue(string $type): void
    {
        foreach ([[], ['id' => null], ['id' => '']] as $uriVariables) {
            $parser = new UriVariableParser($uriVariables);

            self::assertFalse($parser->has('id'));
            self::assertNull(self::read($parser, $type, true));

            try {
                self::read($parser, $type, false);
                self::fail('A missing URI variable must throw.');
            } catch (MissingUriVariableException $exception) {
                self::assertStringContainsString('{id}', $exception->getMessage());
            }
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideTypes(): iterable
    {
        yield 'int' => ['int'];
        yield 'string' => ['string'];
        yield 'uuid' => ['uuid'];
        yield 'ulid' => ['ulid'];
    }

    public function testFactory(): void
    {
        $factory = new UriVariableParserFactory();

        self::assertSame(5, $factory->createFromUriVariables(['id' => 5])->getInt('id'));
        self::assertSame(5, $factory->createFromContext(['uri_variables' => ['id' => 5]])->getInt('id'));
        self::assertNull($factory->createFromContext([])->getIntOrNull('id'));
    }

    private static function read(UriVariableParser $parser, string $type, bool $optional): mixed
    {
        return match ($type) {
            'int' => $optional ? $parser->getIntOrNull('id') : $parser->getInt('id'),
            'string' => $optional ? $parser->getStringOrNull('id') : $parser->getString('id'),
            'uuid' => $optional ? $parser->getUuidOrNull('id') : $parser->getUuid('id'),
            'ulid' => $optional ? $parser->getUlidOrNull('id') : $parser->getUlid('id'),
            default => throw new \LogicException($type),
        };
    }
}
