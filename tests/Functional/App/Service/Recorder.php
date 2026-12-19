<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Functional\App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;

/**
 * Keeps the messages that reached a handler.
 */
#[Autoconfigure(public: true)]
final class Recorder
{
    /** @var list<object> */
    public array $messages = [];
}
