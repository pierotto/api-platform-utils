<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Message;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Pierotto\ApiPlatformUtils\Exception\InvalidParameterException;
use Pierotto\ApiPlatformUtils\Message\UriVariableBinder;
use Symfony\Component\Uid\Ulid;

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

    public function testAnIdTheObjectGuardsIsLeftAlone(): void
    {
        $entity = new class {
            public private(set) int $id = 1;
            public static int $static = 1;
            private int $hidden = 1;

            public function hidden(): int
            {
                return $this->hidden;
            }
        };

        UriVariableBinder::bind($entity, ['id' => '5', 'hidden' => '5', 'static' => '5']);

        self::assertSame(1, $entity->id);
        self::assertSame(1, $entity->hidden());
        self::assertSame(1, $entity::$static);
    }

    public function testAReadonlyPropertyWithTheSameValueIsFine(): void
    {
        $message = new ReadonlyMessage(5);

        UriVariableBinder::bind($message, ['id' => '5']);

        self::assertSame(5, $message->id);
    }

    public function testAReadonlyPropertyWithAnotherValueIsAMistake(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('must not be readonly');

        UriVariableBinder::bind(new ReadonlyMessage(9), ['id' => '5']);
    }
}
