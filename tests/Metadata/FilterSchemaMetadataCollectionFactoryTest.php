<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Metadata;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\HeaderParameter;
use ApiPlatform\Metadata\HttpOperation;
use ApiPlatform\Metadata\Operations;
use ApiPlatform\Metadata\Parameters;
use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\Metadata\Resource\Factory\ResourceMetadataCollectionFactoryInterface;
use ApiPlatform\Metadata\Resource\ResourceMetadataCollection;
use PHPUnit\Framework\TestCase;
use Pierotto\ApiPlatformUtils\Metadata\FilterSchemaMetadataCollectionFactory;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Service\DirectionFilter;
use Symfony\Component\DependencyInjection\Container;

final class FilterSchemaMetadataCollectionFactoryTest extends TestCase
{
    public function testAQueryAndAHeaderParameterOfTheSameNameBothStay(): void
    {
        $parameters = new Parameters([
            new QueryParameter(key: 'direction', filter: new DirectionFilter()),
            new HeaderParameter(key: 'direction', schema: ['type' => 'integer']),
            new QueryParameter(key: 'plain'),
        ]);

        $operations = $this->process(new Operations([
            'list' => new GetCollection(name: 'list', parameters: $parameters),
            'detail' => new Get(name: 'detail'),
        ]));

        self::assertSame(['list', 'detail'], \array_keys(\iterator_to_array($operations)));
        self::assertNull(\iterator_to_array($operations)['detail']->getParameters());
        $result = \iterator_to_array($operations)['list']->getParameters();
        self::assertNotNull($result);
        self::assertCount(3, $result);
        self::assertSame(['type' => 'string', 'enum' => ['asc', 'desc']], $result->get('direction')?->getSchema());
        self::assertSame(['type' => 'integer'], $result->get('direction', HeaderParameter::class)?->getSchema());
        self::assertNull($result->get('plain')?->getSchema());
    }

    /**
     * @param Operations<HttpOperation> $operations
     *
     * @return Operations<HttpOperation>
     */
    private function process(Operations $operations): Operations
    {
        $decorated = self::createStub(ResourceMetadataCollectionFactoryInterface::class);
        $decorated->method('create')->willReturn(new ResourceMetadataCollection(self::class, [new ApiResource()->withOperations($operations)]));

        $resource = new FilterSchemaMetadataCollectionFactory($decorated, new Container())->create(self::class)[0];
        self::assertInstanceOf(ApiResource::class, $resource);
        $result = $resource->getOperations();
        self::assertNotNull($result);

        return $result;
    }
}
