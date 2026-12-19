<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Message;

final readonly class ReadonlyMessage
{
    public function __construct(
        public int $id,
    ) {
    }
}
