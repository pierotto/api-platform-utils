<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource;

use ApiPlatform\Metadata\Put;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Service\ParcelInput;

#[Put(uriTemplate: '/parcels/{number}', uriVariables: ['number'], read: false, input: ParcelInput::class, messenger: 'input', output: false, status: 202)]
final class Parcel
{
    public string $number = '';
}
