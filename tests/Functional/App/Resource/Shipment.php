<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource;

use ApiPlatform\Metadata\Post;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Service\ParcelAddress;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Status;
use Symfony\Component\Uid\Uuid;

/**
 * Without an `input` class, so API Platform keeps the operation in the context of nested values.
 */
#[Post(uriTemplate: '/shipments', messenger: true, output: false, status: 202)]
final class Shipment
{
    public ?Uuid $owner = null;
    public ?\DateTimeImmutable $sentAt = null;
    public ?Status $status = null;
    public ?ParcelAddress $address = null;
}
