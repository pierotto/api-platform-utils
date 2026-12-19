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
final readonly class QueryProvider implements ProviderInterface
{
    public function __construct(
        private QueryParserFactory $queryParserFactory,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): Probe
    {
        $query = $this->queryParserFactory->createFromContext($context);

        return new Probe([
            'required' => $query->getInt('required'),
            'id' => $query->getIdOrNull('id'),
            'ids' => $query->getIdsOrNull('ids'),
            'uuid' => $query->getUuidOrNull('uuid')?->toRfc4122(),
            'date' => $query->getDateOrNull('date')?->format('Y-m-d'),
            'status' => $query->getEnumOrNull('status', Status::class)?->value,
        ]);
    }
}
