<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Message;

use ApiPlatform\Metadata\HttpOperation;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Serializer\Normalizer\DenormalizerAwareInterface;
use Symfony\Component\Serializer\Normalizer\DenormalizerAwareTrait;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

/**
 * Without this, `PATCH /books/{id}` reaches its handler with an empty id, or with the one the
 * client put in the body. Runs for a message only: API Platform loads an entity by the URL
 * itself, and a property of it that shares the name of a URI variable belongs to the client. The
 * flag stays in the context of nested objects, so they are left alone.
 *
 * @internal
 */
final class UriVariablesDenormalizer implements DenormalizerInterface, DenormalizerAwareInterface
{
    use DenormalizerAwareTrait;

    private const string ALREADY_CALLED = 'pierotto_uri_variables_denormalizer_called';

    /**
     * @param array<string, mixed> $context
     */
    public function denormalize(mixed $data, string $type, ?string $format = null, array $context = []): mixed
    {
        // With `use_symfony_listeners` and `read: false` API Platform drops a malformed UUID or ULID
        // without an error, and the message would reach its handler with no id.
        if ([] === $context['uri_variables'] && $context['operation'] instanceof HttpOperation && [] !== ($context['operation']->getUriVariables() ?? [])) {
            throw new NotFoundHttpException('Invalid uri variables.');
        }

        $object = $this->denormalizer->denormalize($data, $type, $format, [self::ALREADY_CALLED => true] + $context);

        if (\is_object($object) && \is_array($context['uri_variables'] ?? null)) {
            UriVariableBinder::bind($object, $context['uri_variables']);
        }

        return $object;
    }

    /**
     * @param array<string, mixed> $context
     */
    public function supportsDenormalization(mixed $data, string $type, ?string $format = null, array $context = []): bool
    {
        $operation = $context['operation'] ?? null;

        return !isset($context[self::ALREADY_CALLED])
            && isset($context['uri_variables'])
            && $operation instanceof HttpOperation
            && false !== ($operation->getMessenger() ?? false);
    }

    /**
     * @return array<string, bool>
     */
    public function getSupportedTypes(?string $format): array
    {
        return ['*' => false];
    }
}
