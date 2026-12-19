<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Message;

use ApiPlatform\Metadata\HttpOperation;
use Symfony\Component\Serializer\Normalizer\DenormalizerAwareInterface;
use Symfony\Component\Serializer\Normalizer\DenormalizerAwareTrait;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

/**
 * Drops `id`, `@id` and `@type` from the body of a write that goes to Messenger. A message is
 * never loaded from the database, so an `id` in a POST could only turn a create into an update,
 * and an `@id` sent back from a previous read makes API Platform load a resource of another class.
 *
 * @internal
 */
final class BodyIdentityDenormalizer implements DenormalizerInterface, DenormalizerAwareInterface
{
    use DenormalizerAwareTrait;

    private const string ALREADY_CALLED = 'pierotto_body_identity_denormalizer_called';

    /**
     * @param array<string, mixed> $context
     */
    public function denormalize(mixed $data, string $type, ?string $format = null, array $context = []): mixed
    {
        if (\is_array($data)) {
            unset($data['id'], $data['@id'], $data['@type']);
        }

        return $this->denormalizer->denormalize($data, $type, $format, [self::ALREADY_CALLED => true] + $context);
    }

    /**
     * @param array<string, mixed> $context
     */
    public function supportsDenormalization(mixed $data, string $type, ?string $format = null, array $context = []): bool
    {
        $operation = $context['operation'] ?? null;

        return \is_array($data)
            && !isset($context[self::ALREADY_CALLED])
            && $operation instanceof HttpOperation
            && false !== ($operation->getMessenger() ?? false)
            && $operation->getClass() === $type;
    }

    /**
     * @return array<string, bool>
     */
    public function getSupportedTypes(?string $format): array
    {
        return ['*' => false];
    }
}
