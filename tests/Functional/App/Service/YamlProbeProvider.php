<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Functional\App\Service;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Pierotto\ApiPlatformUtils\Parser\QueryParserFactory;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\YamlProbe;

/**
 * @implements ProviderInterface<YamlProbe>
 */
final readonly class YamlProbeProvider implements ProviderInterface
{
    public function __construct(
        private QueryParserFactory $queryParserFactory,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): YamlProbe
    {
        $declared = $this->queryParserFactory->createFromOperation($operation);

        return new YamlProbe([
            'declared' => $declared->getStringArrayOrNull('urls[]'),
            'context' => $this->queryParserFactory->createFromContext($context)->getStringArrayOrNull('urls'),
            'limit' => $declared->getIntOrNull('limit'),
        ]);
    }
}
