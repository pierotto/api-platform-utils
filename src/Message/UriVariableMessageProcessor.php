<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Message;

use ApiPlatform\Metadata\DeleteOperationInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;

/**
 * API Platform hands its Messenger processor null when the request has no body to deserialize, so
 * the message is built here from the URI variables: for a DELETE, and for an operation with
 * `deserialize: false`. A resource that the operation loaded is not its message when it has an
 * `input` class.
 *
 * @internal
 *
 * @implements ProcessorInterface<mixed, mixed>
 */
final readonly class UriVariableMessageProcessor implements ProcessorInterface
{
    /**
     * @param ProcessorInterface<mixed, mixed> $inner
     */
    public function __construct(
        private ProcessorInterface $inner,
    ) {
    }

    /**
     * @param array<string, mixed> $uriVariables
     * @param array<string, mixed> $context
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        // `false ===` and not `!`: null means the operation says nothing, as a PATCH does.
        if ($operation instanceof DeleteOperationInterface || false === $operation->canDeserialize()) {
            $input = $operation->getInput();
            $inputClass = \is_array($input) && \is_string($input['class'] ?? null) ? $input['class'] : null;

            if (null === $data || (null !== $inputClass && !$data instanceof $inputClass)) {
                $data = $this->createMessage($inputClass ?? $operation->getClass(), $uriVariables);
            }
        }

        return $this->inner->process($data, $operation, $uriVariables, $context);
    }

    /**
     * @param array<string, mixed> $uriVariables
     */
    private function createMessage(?string $class, array $uriVariables): ?object
    {
        if (null === $class || !\class_exists($class)) {
            return null;
        }

        $message = new $class();
        UriVariableBinder::bind($message, $uriVariables);

        return $message;
    }
}
