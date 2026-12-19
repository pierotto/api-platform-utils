<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource;

use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use Symfony\Component\Validator\Constraints as Assert;

#[Post(uriTemplate: '/books', messenger: true, output: Book::class)]
#[Put(uriTemplate: '/books/{id}', uriVariables: ['id'], read: false, messenger: true, output: Book::class)]
#[Patch(uriTemplate: '/books/{id}', uriVariables: ['id'], read: false, messenger: true, output: Book::class)]
final class SaveBook
{
    public ?int $id = null;

    #[Assert\NotBlank]
    public ?string $title = null;
}
