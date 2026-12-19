<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Functional\App;

enum Status: string
{
    case Draft = 'draft';
    case Published = 'published';
}
