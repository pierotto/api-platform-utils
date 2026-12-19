<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Functional\App\Service;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Pierotto\ApiPlatformUtils\Parser\UriVariableParserFactory;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource\Shelf;

/**
 * @implements ProviderInterface<Shelf>
 */
final readonly class ShelfProvider implements ProviderInterface
{
    public function __construct(
        private UriVariableParserFactory $uriVariableParserFactory,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): Shelf
    {
        return new Shelf($this->uriVariableParserFactory->createFromContext($context)->getUlid('id'));
    }
}
