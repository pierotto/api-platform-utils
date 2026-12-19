<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Message;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Pierotto\ApiPlatformUtils\Exception\InvalidParameterException;
use Pierotto\ApiPlatformUtils\Message\UriVariableBinder;
use Pierotto\ApiPlatformUtils\Tests\Parser\Color;
use Pierotto\ApiPlatformUtils\Tests\Parser\Priority;
use Symfony\Component\Uid\Ulid;
use Symfony\Component\Uid\Uuid;

final class UriVariableBinderTest extends TestCase
{
    private const string ULID = '01ARZ3NDEKTSV4RRFFQ69G5FAV';

    public function testValuesAreCastToTheTypeOfTheProperty(): void
    {
        $message = new class {
            public ?int $int = null;
            public int $sameInt = 0;
            public ?string $string = null;
            public string $stringFromInt = '';
            public ?string $stringFromUlid = null;
            public ?Ulid $ulid = null;
            /** @var mixed */
            public $untyped;
        };

        UriVariableBinder::bind($message, [
            'int' => '5',
            'sameInt' => 6,
            'string' => 'abc',
            'stringFromInt' => 7,
            'stringFromUlid' => Ulid::fromString(self::ULID),
            'ulid' => Ulid::fromString(self::ULID),
            'untyped' => 8,
            'unknown' => 'ignored',
        ]);

        self::assertSame(5, $message->int);
        self::assertSame(6, $message->sameInt);
        self::assertSame('abc', $message->string);
        self::assertSame('7', $message->stringFromInt);
        self::assertSame(self::ULID, $message->stringFromUlid);
        self::assertSame(self::ULID, (string) $message->ulid);
        self::assertSame('8', $message->untyped);
    }

    #[DataProvider('provideInvalidInts')]
    public function testAMalformedIntIsRefusedRatherThanCast(mixed $value): void
    {
        $message = new class {
            public ?int $id = null;
        };

        $this->expectException(InvalidParameterException::class);
        UriVariableBinder::bind($message, ['id' => $value]);
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function provideInvalidInts(): iterable
    {
        yield 'text' => ['abc'];
        yield 'number and text' => ['12abc'];
        yield 'overflow' => [\PHP_INT_MAX . '0'];
        yield 'object' => [Ulid::fromString(self::ULID)];
        yield 'array' => [['5']];
    }

    public function testAnArrayIsNotText(): void
    {
        $message = new class {
            public ?string $id = null;
        };

        $this->expectException(InvalidParameterException::class);
        UriVariableBinder::bind($message, ['id' => ['a']]);
    }

    #[DataProvider('provideLocked')]
    public function testAPropertyThatCannotBeWrittenIsAMistakeWhateverItsValue(object $message): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('$id is named after a URI variable, so it must be public and writable.');

        UriVariableBinder::bind($message, ['id' => '5']);
    }

    /**
     * @return iterable<string, array{object}>
     */
    public static function provideLocked(): iterable
    {
        yield 'readonly with the same value' => [new ReadonlyMessage(5)];
        yield 'readonly with another value' => [new ReadonlyMessage(9)];
        yield 'private(set)' => [new class {
            public private(set) ?int $id = null;
        }];
        yield 'protected(set)' => [new class {
            public protected(set) ?int $id = null;
        }];
        yield 'protected' => [new class {
            protected ?int $id = null;
        }];
        yield 'private' => [new class {
            private int $id = 1;

            public function id(): int
            {
                return $this->id;
            }
        }];
        yield 'static' => [new class {
            public static ?int $id = null;
        }];
        yield 'virtual' => [new class {
            public int $id {
                get => 1;
            }
        }];
    }

    public function testAPropertyWithASetHookIsWritable(): void
    {
        $message = new class {
            public int $written = 0;

            public string $id {
                get => (string) $this->written;
                set(int|string $value) {
                    $this->written = (int) $value;
                }
            }
        };

        UriVariableBinder::bind($message, ['id' => '5']);

        self::assertSame(5, $message->written);
    }

    public function testTextIsConvertedToTheTypeOfTheProperty(): void
    {
        $message = new TypedMessage();
        $uuid = '0190b5a4-7c1e-7d3a-9f00-1234567890ab';

        UriVariableBinder::bind($message, [
            'uuid' => $uuid,
            'uuidV7' => $uuid,
            'ulid' => self::ULID,
            'color' => 'red',
            'priority' => '2',
            'float' => '5.5',
            'bool' => 'false',
            'intOrString' => '5',
            'uuidOrString' => 'abc',
        ]);

        self::assertEquals(Uuid::fromString($uuid), $message->uuid);
        self::assertEquals(Uuid::fromString($uuid), $message->uuidV7);
        self::assertEquals(Ulid::fromString(self::ULID), $message->ulid);
        self::assertSame(Color::Red, $message->color);
        self::assertSame(Priority::High, $message->priority);
        self::assertSame(5.5, $message->float);
        self::assertFalse($message->bool);
        self::assertSame('5', $message->intOrString);
        self::assertSame('abc', $message->uuidOrString);
    }

    #[DataProvider('provideMalformed')]
    public function testAMalformedValueIsRefused(string $property, mixed $value): void
    {
        $this->expectException(InvalidParameterException::class);

        UriVariableBinder::bind(new TypedMessage(), [$property => $value]);
    }

    /**
     * @return iterable<string, array{string, mixed}>
     */
    public static function provideMalformed(): iterable
    {
        yield 'uuid' => ['uuid', 'abc'];
        yield 'uuid of another version' => ['uuidV7', '9b2e1a4c-3f5d-4c6b-8a7e-1234567890ab'];
        yield 'ulid' => ['ulid', 'abc'];
        yield 'enum' => ['color', 'green'];
        yield 'int enum' => ['priority', '3'];
        yield 'float' => ['float', 'abc'];
        yield 'bool' => ['bool', 'abc'];
        yield 'text that is not UTF-8' => ['uuidOrString', "\xFF"];
        yield 'text with a null byte' => ['uuidOrString', "a\0"];
    }

    #[DataProvider('provideUnsupported')]
    public function testAnUnsupportedTypeIsAMistake(string $property): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('type');

        UriVariableBinder::bind(new TypedMessage(), [$property => '5']);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideUnsupported(): iterable
    {
        yield 'object' => ['object'];
        yield 'array' => ['array'];
        yield 'date' => ['date'];
    }
}
