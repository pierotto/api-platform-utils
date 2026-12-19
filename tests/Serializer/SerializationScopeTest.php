<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Serializer;

use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use PHPUnit\Framework\TestCase;
use Pierotto\ApiPlatformUtils\Exception\UnscopedOperationException;
use Pierotto\ApiPlatformUtils\Serializer\SerializationScope;

final class SerializationScopeTest extends TestCase
{
    public function testTheRootOperationDecides(): void
    {
        self::assertTrue(SerializationScope::isCollectionRequest(['operation' => new GetCollection()]));
        self::assertTrue(SerializationScope::isCollectionRequest(['root_operation' => new GetCollection()]));
        self::assertTrue(SerializationScope::isCollectionRequest(['root_operation' => new GetCollection(), 'operation' => new Get()]));
        self::assertFalse(SerializationScope::isCollectionRequest(['operation' => new Get()]));
        self::assertFalse(SerializationScope::isCollectionRequest([]));
    }

    public function testAnUnscopedOperationIsNamed(): void
    {
        self::assertStringContainsString('operation books on Book', UnscopedOperationException::create('Book', 'books')->getMessage());
        self::assertStringContainsString('(unnamed)', UnscopedOperationException::create('Book', null)->getMessage());
        self::assertStringContainsString('{shelfId}', UnscopedOperationException::missingUriVariable('Book', 'books', 'shelfId')->getMessage());
    }
}
