<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\Post;

#[Post(uriTemplate: '/reviews', messenger: true, output: false, status: 202)]
final class ReviewBook
{
    #[ApiProperty(writableLink: true)]
    public ?Book $book = null;
}
