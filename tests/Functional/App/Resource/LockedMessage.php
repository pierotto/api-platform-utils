<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource;

use ApiPlatform\Metadata\Put;

#[Put(uriTemplate: '/locked/{id}', uriVariables: ['id'], read: false, messenger: true, output: false, status: 202)]
final class LockedMessage
{
    public function __construct(
        public private(set) ?int $id = null,
    ) {
    }
}
