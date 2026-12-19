<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Functional\App\Service;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Pierotto\ApiPlatformUtils\Parser\QueryParserFactory;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource\Probe;

/**
 * @implements ProviderInterface<Probe>
 */
final readonly class UndeclaredQueryProvider implements ProviderInterface
{
    public function __construct(
        private QueryParserFactory $queryParserFactory,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): Probe
    {
        return new Probe(['page' => $this->queryParserFactory->createFromOperation($operation)->getIntOrNull('page')]);
    }
}
