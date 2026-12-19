<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Functional\App\Service;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource\Tag;
use Symfony\Component\Uid\Uuid;

/**
 * @implements ProviderInterface<Tag>
 */
final readonly class TagProvider implements ProviderInterface
{
    public const string ID = '0190b5a4-7c1e-7d3a-9f00-1234567890ab';

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): Tag
    {
        return new Tag(Uuid::fromString(self::ID));
    }
}
