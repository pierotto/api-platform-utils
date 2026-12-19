<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Parser;

use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\HeaderParameter;
use ApiPlatform\Metadata\Parameters;
use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\State\ParameterNotFound;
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

    /**
     * @param array<string, QueryParameter|HeaderParameter> $parameters
     */
    private function declared(array $parameters): QueryParser
    {
        foreach ($parameters as $key => $parameter) {
            $parameters[$key] = $parameter->withKey($key);
        }

        return $this->factory()->createFromOperation(new Get(name: 'books', parameters: new Parameters($parameters)));
    }

    private function factory(): QueryParserFactory
    {
        return new QueryParserFactory(new ContextRequestParserFactory(new RequestStack()));
    }
}
