<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Metadata;

use ApiPlatform\Metadata\JsonSchemaFilterInterface;
use ApiPlatform\Metadata\Operations;
use ApiPlatform\Metadata\Parameter;
use ApiPlatform\Metadata\Resource\Factory\ResourceMetadataCollectionFactoryInterface;
use ApiPlatform\Metadata\Resource\ResourceMetadataCollection;
use Psr\Container\ContainerInterface;

/**
 * API Platform copies the schema of a filter to its parameter before YAML is read, so a parameter
 * declared there stays without one.
 *
 * @internal
 */
final readonly class FilterSchemaMetadataCollectionFactory implements ResourceMetadataCollectionFactoryInterface
{
    public function __construct(
        private ResourceMetadataCollectionFactoryInterface $decorated,
        private ContainerInterface $filterLocator,
    ) {
    }

    public function create(string $resourceClass): ResourceMetadataCollection
    {
        $collection = $this->decorated->create($resourceClass);

        foreach ($collection as $resource) {
            $operations = $resource->getOperations() ?? new Operations();
            foreach ($operations as $name => $operation) {
                $parameters = $operation->getParameters();
                if (null === $parameters) {
                    continue;
                }

                foreach ($parameters as $key => $parameter) {
                    $parameters = $parameters->with($key, $this->withFilterSchema($parameter));
                }

                $operations->add($name, $operation->withParameters($parameters));
            }
        }

        return $collection;
    }

    private function withFilterSchema(Parameter $parameter): Parameter
    {
        if (null !== $parameter->getSchema()) {
            return $parameter;
        }

        $filter = $parameter->getFilter();
        if (\is_string($filter) && $this->filterLocator->has($filter)) {
            $filter = $this->filterLocator->get($filter);
        }

        $schema = $filter instanceof JsonSchemaFilterInterface ? $filter->getSchema($parameter) : [];

        // @phpstan-ignore argument.type (API Platform documents only the type key)
        return [] === $schema ? $parameter : $parameter->withSchema($schema);
    }
}
