<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Functional\App\Service;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Pierotto\ApiPlatformUtils\Parser\QueryParserFactory;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource\Probe;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Status;

/**
 * @implements ProviderInterface<Probe>
 */
final readonly class DeclaredQueryProvider implements ProviderInterface
{
    public function __construct(
        private QueryParserFactory $queryParserFactory,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): Probe
    {
        $query = $this->queryParserFactory->createFromOperation($operation);

        return new Probe([
            'limit' => $query->getInt('limit'),
            'status' => $query->getEnumOrNull('status', Status::class)?->value,
            'ids' => $query->getIdsOrNull('ids'),
        ]);
    }
}
