<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Message;

use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\HttpOperation;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\State\ProcessorInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Pierotto\ApiPlatformUtils\Message\UriVariableMessageProcessor;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource\ArchiveBook;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Service\PurgeBook;

final class UriVariableMessageProcessorTest extends TestCase
{
    /**
     * @param class-string|null $expected
     */
    #[DataProvider('provideOperations')]
    public function testWhichMessageIsBuilt(HttpOperation $operation, ?string $expected): void
    {
        $message = $this->process(null, $operation->withClass(ArchiveBook::class));

        if (null === $expected) {
            self::assertNull($message);

            return;
        }

        self::assertInstanceOf($expected, $message);
        self::assertSame(5, \get_object_vars($message)['id']);
    }

    /**
     * @return iterable<string, array{HttpOperation, class-string|null}>
     */
    public static function provideOperations(): iterable
    {
        yield 'DELETE' => [new Delete(), ArchiveBook::class];
        yield 'POST without a body' => [new Post(deserialize: false), ArchiveBook::class];
        yield 'input class' => [new Post(deserialize: false, input: ['class' => PurgeBook::class]), PurgeBook::class];
        yield 'no input' => [new Post(deserialize: false, input: ['class' => null]), ArchiveBook::class];
        yield 'POST with a body' => [new Post(deserialize: true), null];
        yield 'PATCH that says nothing about its body' => [new Patch(), null];
    }

    public function testExistingDataIsPassedOn(): void
    {
        $data = new \stdClass();

        self::assertSame($data, $this->process($data, new Delete(class: ArchiveBook::class)));
    }

    public function testLoadedDataDoesNotReplaceTheInputClass(): void
    {
        foreach ([new Delete(input: ['class' => PurgeBook::class]), new Post(deserialize: false, input: ['class' => PurgeBook::class])] as $operation) {
            $message = $this->process(new \stdClass(), $operation);

            self::assertInstanceOf(PurgeBook::class, $message);
            self::assertSame(5, $message->id);
        }
    }

    public function testAnInstanceOfTheInputClassIsPassedOn(): void
    {
        $data = new PurgeBook();

        self::assertSame($data, $this->process($data, new Delete(input: ['class' => PurgeBook::class])));
    }

    public function testABodyThatWasReadIsPassedOn(): void
    {
        $data = new \stdClass();

        self::assertSame($data, $this->process($data, new Post(deserialize: true, input: ['class' => PurgeBook::class])));
    }

    private function process(mixed $data, Operation $operation): mixed
    {
        $inner = new class implements ProcessorInterface {
            public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
            {
                return $data;
            }
        };

        return new UriVariableMessageProcessor($inner)->process($data, $operation, ['id' => '5']);
    }
}
