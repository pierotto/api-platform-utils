<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource;

use ApiPlatform\Metadata\Post;

#[Post(uriTemplate: '/catalogue/refresh', messenger: true, output: false, status: 202)]
final class RefreshCatalogue
{
    public bool $force = false;
}
