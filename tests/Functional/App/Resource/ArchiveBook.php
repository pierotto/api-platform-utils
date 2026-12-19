<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource;

use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Post;

#[Post(uriTemplate: '/books/{id}/archive', uriVariables: ['id'], status: 202, read: false, deserialize: false, output: false, messenger: true)]
#[Delete(uriTemplate: '/books/{id}', uriVariables: ['id'], read: false, messenger: true)]
final class ArchiveBook
{
    public ?int $id = null;
}
