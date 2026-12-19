<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\Get;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Service\ShelfProvider;
use Symfony\Component\Uid\Ulid;

#[Get(provider: ShelfProvider::class)]
final class Shelf
{
    public function __construct(
        #[ApiProperty(identifier: true)]
        public Ulid $id,
    ) {
    }
}
