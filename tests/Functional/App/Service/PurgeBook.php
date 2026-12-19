<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Functional\App\Service;

use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
final class PurgeBook
{
    public ?int $id = null;
}
