<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Parser;

use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\HeaderParameter;
use ApiPlatform\Metadata\Parameters;
use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\State\ParameterNotFound;
use ApiPlatform\State\Util\RequestParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Pierotto\ApiPlatformUtils\Exception\InvalidParameterException;
use Pierotto\ApiPlatformUtils\Exception\UndeclaredQueryParameterException;
use Pierotto\ApiPlatformUtils\Parser\ContextRequestParserFactory;
use Pierotto\ApiPlatformUtils\Parser\QueryParser;
use Pierotto\ApiPlatformUtils\Parser\QueryParserFactory;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

final class QueryParserFactoryTest extends TestCase
{
    public function testTheFiltersOfTheContextAreRead(): void
    {
        $context = ['filters' => ['id' => '5'], 'request' => Request::create('/?id=6')];

        self::assertSame(5, $this->factory()->createFromContext($context)->getId('id'));
    }

    public function testAContextWithoutFiltersFallsBackToItsRequest(): void
    {
        self::assertSame(6, $this->factory()->createFromContext(['request' => Request::create('/?id=6')])->getId('id'));
    }

    public function testAContextWithNothingToReadThrows(): void
    {
        $this->expectException(\LogicException::class);

        $this->factory()->createFromContext([]);
    }

    public function testAControllerReadsItsRequest(): void
    {
        self::assertSame([1, 2], $this->factory()->createFromRequest(Request::create('/?ids=1,2'))->getIds('ids'));
    }

    public function testAKeyWithADotIsKept(): void
    {
        $request = Request::create('/?branch.id=5&a%20b=6&c.d%5Be.f%5D=7&5=8&=9');
        foreach ([$this->factory()->createFromRequest($request), $this->factory()->createFromContext(['request' => $request])] as $query) {
            self::assertSame(5, $query->getId('branch.id'));
            self::assertSame(6, $query->getId('a b'));
            self::assertSame(7, $query->getId('c.d[e.f]'));
            self::assertSame(8, $query->getId('5'));
        }
    }

    #[DataProvider('provideQueryStrings')]
    public function testAQueryIsParsedTheWayApiPlatformDoesIt(string $queryString): void
    {
        // @phpstan-ignore staticMethod.internalClass (the point is to match it)
        $expected = RequestParser::parseRequestParams($queryString);
        $request = new Request(server: ['QUERY_STRING' => $queryString]);

        self::assertEquals(new QueryParser($expected), $this->factory()->createFromRequest($request));
    }

    /**
     * @return iterable<array{string}>
     */
    public static function provideQueryStrings(): iterable
    {
        yield ['a=1&b=2'];
        yield ['a.b=1&a_b=2'];
        yield ['ids%5B%5D=1&ids[]=2'];
        yield ['date%5Bafter%5D=2026-01-01&date[before]=2026-02-01'];
        yield ['q=a+b%26c%3Dd'];
        yield ['flag&a='];
        yield ['a=1&a=2'];
        yield ['12=a&%C3%A1=b'];
    }

    public function testARequestWithoutAQueryString(): void
    {
        self::assertFalse($this->factory()->createFromRequest(Request::create('/'))->has('id'));
        self::assertSame(5, $this->factory()->createFromRequest(Request::create('/', 'GET', ['id' => 5]))->getId('id'));
        self::assertSame(5, $this->factory()->createFromRequest(new Request(['id' => '5']))->getId('id'));
    }

    public function testANestedKeyIsReadByItsName(): void
    {
        $query = $this->factory()->createFromContext(['filters' => ['date' => ['after' => '2026-01-02', 'before' => 'x'], 'text' => 'a']]);

        self::assertSame('2026-01-02', $query->getDateOrNull('date[after]')?->format('Y-m-d'));
        self::assertNull($query->getDateOrNull('date[on]'));
        self::assertNull($query->getDateOrNull('text[after]'));
        self::assertTrue($query->has('date[before]'));

        $this->expectException(InvalidParameterException::class);
        $this->expectExceptionMessage('Parameter "date[before]" has an invalid value.');
        $query->getDateOrNull('date[before]');
    }

    public function testTheRequestComesFromTheContextOrTheStack(): void
    {
        $current = Request::create('/current');
        $own = Request::create('/own');
        $factory = new ContextRequestParserFactory(new RequestStack([$current]));

        self::assertSame($own, $factory->createFromContext(['request' => $own]));
        self::assertSame($current, $factory->createFromContext([]));
    }

    public function testDeclaredParameters(): void
    {
        $query = $this->declared([
            'sent' => new QueryParameter()->withValue('5'),
            'default' => new QueryParameter(default: 10),
            'not_sent' => new QueryParameter()->withValue(new ParameterNotFound()),
            'false' => new QueryParameter()->withValue(false),
            'malformed' => new QueryParameter()->withValue('abc'),
        ]);

        self::assertSame(5, $query->getInt('sent'));
        self::assertSame(10, $query->getInt('default'));
        self::assertNull($query->getIntOrNull('not_sent'));
        self::assertFalse($query->getBool('false'));

        $this->expectException(InvalidParameterException::class);
        $query->getIntOrNull('malformed');
    }

    public function testAnUndeclaredParameterThrowsEvenForAnOptionalGetter(): void
    {
        $query = $this->declared(['limit' => new QueryParameter()]);

        $this->expectException(UndeclaredQueryParameterException::class);
        $this->expectExceptionMessage('Query parameter "page" is not declared under the parameters of operation "books".');
        $query->getIntOrNull('page');
    }

    public function testAnOperationWithoutParametersDeclaresNothing(): void
    {
        $this->expectException(UndeclaredQueryParameterException::class);

        $this->factory()->createFromOperation(new Get(name: 'books'))->getIntOrNull('page');
    }

    public function testAHeaderIsNotAQueryParameter(): void
    {
        $query = $this->declared(['X-Limit' => new HeaderParameter()->withValue('5')]);

        $this->expectException(UndeclaredQueryParameterException::class);
        $query->getIntOrNull('X-Limit');
    }

    public function testADeclaredArrayIsReadAsAList(): void
    {
        $array = ['type' => 'array'];
        $query = $this->declared([
            'ids' => new QueryParameter(schema: $array)->withValue(['1', '2', '1']),
            'empty' => new QueryParameter(schema: $array)->withValue([]),
            'malformed' => new QueryParameter(schema: $array)->withValue(['1', 'x']),
            'nested' => new QueryParameter(schema: $array)->withValue([['1']]),
            'text' => new QueryParameter()->withValue(['1']),
        ]);

        self::assertSame([1, 2], $query->getIds('ids'));
        self::assertNull($query->getIdsOrNull('empty'));

        foreach (['malformed', 'nested', 'text'] as $key) {
            try {
                $query->getIdsOrNull($key);
                self::fail($key . ' must be refused.');
            } catch (InvalidParameterException $exception) {
                self::assertSame($key, $exception->parameter);
            }
        }
    }

    public function testSeparatelyDeclaredOrderKeysAreReadAsOneSort(): void
    {
        $sortable = ['name' => 'b.name', 'date' => 'b.date'];
        $sent = $this->declared([
            'order[name]' => new QueryParameter()->withValue(new ParameterNotFound()),
            'order[date]' => new QueryParameter()->withValue('asc'),
        ]);
        $notSent = $this->declared(['order[name]' => new QueryParameter()->withValue(new ParameterNotFound())]);

        self::assertSame(['b.date', \SortDirection::Ascending], $sent->getSort('order', $sortable, 'b.id'));
        self::assertSame(['b.id', \SortDirection::Descending], $notSent->getSort('order', $sortable, 'b.id'));
    }

    public function testTheOrderInTheUrlDecidesAndNotTheOneOfTheDeclaration(): void
    {
        $sortable = ['name' => 'b.name', 'date' => 'b.date'];
        $request = Request::create('/?order[date]=desc&order[name]=asc');
        $parameters = [
            'order[name]' => new QueryParameter()->withValue('asc'),
            'order[date]' => new QueryParameter()->withValue('desc'),
        ];

        $declared = $this->declared($parameters, $request)->getSort('order', $sortable, 'b.id');

        self::assertSame(['b.date', \SortDirection::Descending], $declared);
        self::assertSame($this->factory()->createFromRequest($request)->getSort('order', $sortable, 'b.id'), $declared);
    }

    public function testAnOrderSentByTheClientGoesBeforeADefaultOne(): void
    {
        $query = $this->declared([
            'order[name]' => new QueryParameter(default: 'asc'),
            'order[date]' => new QueryParameter()->withValue('desc'),
        ], Request::create('/?order[date]=desc'));

        self::assertSame(['date', \SortDirection::Descending], $query->getSort('order', ['name' => 'name', 'date' => 'date'], 'id'));
    }

    public function testAnOrderDeclaredBothWaysIsNotLost(): void
    {
        $key = new QueryParameter()->withValue('asc');
        $missing = new QueryParameter()->withValue(new ParameterNotFound());
        $whole = new QueryParameter()->withValue(['date' => 'desc', 'name' => 'asc']);

        foreach ([['order[name]' => $key, 'order' => $missing], ['order' => $missing, 'order[name]' => $key]] as $parameters) {
            self::assertSame(['name', \SortDirection::Ascending], $this->declared($parameters)->getSort('order', ['name' => 'name'], 'id'));
        }
        foreach ([['order[name]' => $key, 'order' => $whole], ['order' => $whole, 'order[name]' => $key]] as $parameters) {
            self::assertSame(['date', \SortDirection::Descending], $this->declared($parameters)->getSort('order', ['name' => 'name', 'date' => 'date'], 'id'));
        }
    }

    /**
     * @param array<string, QueryParameter|HeaderParameter> $parameters
     */
    private function declared(array $parameters, ?Request $request = null): QueryParser
    {
        foreach ($parameters as $key => $parameter) {
            $parameters[$key] = $parameter->withKey($key);
        }

        return $this->factory($request)->createFromOperation(new Get(name: 'books', parameters: new Parameters($parameters)));
    }

    private function factory(?Request $request = null): QueryParserFactory
    {
        $requestStack = new RequestStack(null === $request ? [] : [$request]);

        return new QueryParserFactory(new ContextRequestParserFactory($requestStack), $requestStack);
    }
}
