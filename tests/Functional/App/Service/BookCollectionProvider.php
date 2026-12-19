<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Functional\App\Service;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\Pagination\TraversablePaginator;
use ApiPlatform\State\ProviderInterface;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource\Book;

/**
 * @implements ProviderInterface<Book>
 */
final readonly class BookCollectionProvider implements ProviderInterface
{
    /**
     * @return TraversablePaginator<int, Book>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): TraversablePaginator
    {
        return new TraversablePaginator(new \ArrayIterator([new Book(1, 'Book 1')]), 1, 30, 1);
    }
}
