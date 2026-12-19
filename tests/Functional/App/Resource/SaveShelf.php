<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource;

use ApiPlatform\Metadata\Put;
use Symfony\Component\Uid\Ulid;

#[Put(uriTemplate: '/shelves/{id}', uriVariables: ['id'], read: false, messenger: true, output: false, status: 202)]
final class SaveShelf
{
    public ?Ulid $id = null;
}
