<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource;

use ApiPlatform\Metadata\Post;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Service\RecordingProcessor;

/**
 * Written by a processor, not by Messenger.
 */
#[Post(uriTemplate: '/notes', processor: RecordingProcessor::class)]
final class PlainNote
{
    public ?int $id = null;
}
