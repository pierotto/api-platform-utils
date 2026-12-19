<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\State;

use ApiPlatform\Metadata\HttpOperation;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Post;
use ApiPlatform\State\ProviderInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Pierotto\ApiPlatformUtils\State\EmptyBodyProvider;
use Symfony\Component\HttpFoundation\Request;

final class EmptyBodyProviderTest extends TestCase
{
    #[DataProvider('provideRequests')]
    public function testWhichRequestGetsABody(string $method, HttpOperation $operation, string $content): void
    {
        $request = Request::create('/', $method);
        $request->headers->remove('Content-Type');

        $this->provider()->provide($operation, [], ['request' => $request]);

        self::assertSame($content, $request->getContent());
        self::assertSame('' === $content ? null : 'application/ld+json', $request->headers->get('Content-Type'));
    }

    /**
     * @return iterable<string, array{string, HttpOperation, string}>
     */
    public static function provideRequests(): iterable
    {
        $operation = new Post(inputFormats: ['xml' => ['text/xml'], 'jsonld' => ['application/ld+json']]);

        yield 'POST' => ['POST', $operation, '{}'];
        yield 'PUT' => ['PUT', $operation, '{}'];
        yield 'PATCH' => ['PATCH', $operation, '{}'];
        yield 'DELETE' => ['DELETE', $operation, ''];
        yield 'GET' => ['GET', $operation, ''];
        yield 'operation that does not deserialize' => ['POST', $operation->withDeserialize(false), ''];
        yield 'operation without a JSON format' => ['POST', $operation->withInputFormats(['xml' => ['text/xml']]), ''];
    }

    /**
     * @return EmptyBodyProvider
     */
    private function provider(): ProviderInterface
    {
        return new EmptyBodyProvider(new class implements ProviderInterface {
            public function provide(Operation $operation, array $uriVariables = [], array $context = []): null
            {
                return null;
            }
        });
    }
}
