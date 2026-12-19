<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Message;

use Pierotto\ApiPlatformUtils\Tests\Parser\Color;
use Pierotto\ApiPlatformUtils\Tests\Parser\Priority;
use Symfony\Component\Uid\Ulid;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Uid\UuidV7;

final class TypedMessage
{
    public ?Uuid $uuid = null;
    public ?UuidV7 $uuidV7 = null;
    public ?Ulid $ulid = null;
    public ?Color $color = null;
    public ?Priority $priority = null;
    public ?float $float = null;
    public ?bool $bool = null;
    public int|string|null $intOrString = null;
    public Uuid|string|null $uuidOrString = null;
    public ?\stdClass $object = null;
    /** @var array<mixed>|null */
    public ?array $array = null;
    public ?\DateTimeImmutable $date = null;
}
