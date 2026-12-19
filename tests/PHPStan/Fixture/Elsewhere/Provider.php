<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\PHPStan\Fixture\Elsewhere;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;

final class Provider implements ProviderInterface
{
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ?object
    {
        $id = $uriVariables['id'];

        return $context['request'];
    }
}
