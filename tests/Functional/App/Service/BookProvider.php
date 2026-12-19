<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Functional\App\Service;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Pierotto\ApiPlatformUtils\Parser\UriVariableParserFactory;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource\Book;

/**
 * @implements ProviderInterface<Book>
 */
final readonly class BookProvider implements ProviderInterface
{
    public function __construct(
        private UriVariableParserFactory $uriVariableParserFactory,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ?Book
    {
        $id = $this->uriVariableParserFactory->createFromUriVariables($uriVariables)->getInt('id');

        return $id < 100 ? new Book($id, 'Book ' . $id) : null;
    }
}
