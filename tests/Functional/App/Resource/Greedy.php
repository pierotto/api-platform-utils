<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource;

use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;

#[Post(uriTemplate: '/greedy', messenger: true, output: false, status: 202)]
#[Put(uriTemplate: '/greedy/{id}', uriVariables: ['id'], read: false, messenger: true, output: false, status: 202)]
final class Greedy
{
    public ?int $id = null;
}
