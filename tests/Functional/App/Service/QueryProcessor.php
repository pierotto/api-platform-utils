<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Functional\App\Service;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Pierotto\ApiPlatformUtils\Parser\QueryParserFactory;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource\Probe;

/**
 * @implements ProcessorInterface<mixed, Probe>
 */
final readonly class QueryProcessor implements ProcessorInterface
{
    public function __construct(
        private QueryParserFactory $queryParserFactory,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Probe
    {
        return new Probe(['id' => $this->queryParserFactory->createFromContext($context)->getId('id')]);
    }
}
