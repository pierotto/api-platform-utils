<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Serializer;

use ApiPlatform\Metadata\HttpOperation;
use Pierotto\ApiPlatformUtils\Exception\InvalidRequestBodyException;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

/**
 * Refuses a request body that is not an object or an array. API Platform reads a string body as an
 * IRI and loads the resource it names. A relation inside the body may still be an IRI: that value
 * has a `deserialization_path`.
 *
 * @internal
 */
final readonly class RequestBodyDenormalizer implements DenormalizerInterface
{
    /**
     * @param array<string, mixed> $context
     */
    public function denormalize(mixed $data, string $type, ?string $format = null, array $context = []): never
    {
        throw InvalidRequestBodyException::create();
    }

    /**
     * @param array<string, mixed> $context
     */
    public function supportsDenormalization(mixed $data, string $type, ?string $format = null, array $context = []): bool
    {
        return !\is_array($data)
            && ($context['operation'] ?? null) instanceof HttpOperation
            && !isset($context['deserialization_path']);
    }

    /**
     * @return array<string, bool>
     */
    public function getSupportedTypes(?string $format): array
    {
        return ['*' => false];
    }
}
