<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Functional\App\Service;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;

/**
 * @implements ProcessorInterface<object, object>
 */
final readonly class RecordingProcessor implements ProcessorInterface
{
    public function __construct(
        private Recorder $recorder,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): object
    {
        $this->recorder->messages[] = $data;

        return $data;
    }
}
