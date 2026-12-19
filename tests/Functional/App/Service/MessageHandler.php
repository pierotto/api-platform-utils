<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Functional\App\Service;

use Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource\ArchiveBook;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource\Book;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource\Greedy;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource\LockedMessage;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource\RefreshCatalogue;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource\ReviewBook;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource\SaveBook;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource\SaveShelf;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource\Shipment;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

final readonly class MessageHandler
{
    public function __construct(
        private Recorder $recorder,
    ) {
    }

    #[AsMessageHandler]
    public function save(SaveBook $message): Book
    {
        $this->recorder->messages[] = $message;

        return new Book($message->id ?? 1, $message->title ?? '');
    }

    #[AsMessageHandler]
    public function record(ArchiveBook|Greedy|LockedMessage|ParcelInput|PurgeBook|RefreshCatalogue|ReviewBook|Shipment|SaveShelf $message): void
    {
        $this->recorder->messages[] = $message;
    }
}
