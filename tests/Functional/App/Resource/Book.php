<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Service\BookCollectionProvider;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Service\BookProvider;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Service\PurgeBook;

#[Get(provider: BookProvider::class)]
#[GetCollection(provider: BookCollectionProvider::class)]
#[Delete(uriTemplate: '/books/{id}/purge', read: false, messenger: 'input', input: PurgeBook::class)]
final class Book
{
    public function __construct(
        #[ApiProperty(identifier: true)]
        public int $id,
        public string $title,
        public float $price = 5.0,
    ) {
    }
}
