<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Functional\App\Service;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Pierotto\ApiPlatformUtils\Parser\UriVariableParserFactory;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource\Probe;

/**
 * @implements ProviderInterface<Probe>
 */
final readonly class BrokenUriVariableProvider implements ProviderInterface
{
    public function __construct(
        private UriVariableParserFactory $uriVariableParserFactory,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): Probe
    {
        return new Probe(['id' => $this->uriVariableParserFactory->createFromUriVariables($uriVariables)->getInt('secretName')]);
    }
}
