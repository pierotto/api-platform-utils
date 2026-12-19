<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\Patch;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Service\RecordingProcessor;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Service\TagProvider;
use Symfony\Component\Uid\Uuid;

/**
 * Stands for an entity: loaded by a provider, written without Messenger.
 */
#[Patch(uriTemplate: '/tags/{id}', uriVariables: ['id'], provider: TagProvider::class, processor: RecordingProcessor::class)]
#[Patch(uriTemplate: '/tags/by-slug/{slug}', uriVariables: ['slug'], provider: TagProvider::class, processor: RecordingProcessor::class)]
final class Tag
{
    public function __construct(
        #[ApiProperty(identifier: true)]
        public readonly Uuid $id,
        public string $slug = 'old',
    ) {
    }
}
