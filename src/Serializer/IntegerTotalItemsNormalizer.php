<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Serializer;

use Symfony\Component\Serializer\Normalizer\NormalizerAwareInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * A paginator types its total as float, which {@see JsonLdEncoderFactory} would write as `8.0`.
 *
 * @internal
 */
final readonly class IntegerTotalItemsNormalizer implements NormalizerInterface, NormalizerAwareInterface
{
    public function __construct(
        private NormalizerInterface $inner,
    ) {
    }

    /**
     * @param array<string, mixed> $context
     *
     * @return array<array-key, mixed>|\ArrayObject<array-key, mixed>|string|int|float|bool|null
     */
    public function normalize(mixed $data, ?string $format = null, array $context = []): array|\ArrayObject|string|int|float|bool|null
    {
        $normalized = $this->inner->normalize($data, $format, $context);

        if (\is_array($normalized)) {
            foreach (['totalItems', 'hydra:totalItems'] as $key) {
                if (\is_float($normalized[$key] ?? null)) {
                    $normalized[$key] = (int) $normalized[$key];
                }
            }
        }

        return $normalized;
    }

    /**
     * @param array<string, mixed> $context
     */
    public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
    {
        return $this->inner->supportsNormalization($data, $format, $context);
    }

    /**
     * @return array<string, bool|null>
     */
    public function getSupportedTypes(?string $format): array
    {
        return $this->inner->getSupportedTypes($format);
    }

    public function setNormalizer(NormalizerInterface $normalizer): void
    {
        if ($this->inner instanceof NormalizerAwareInterface) {
            $this->inner->setNormalizer($normalizer);
        }
    }
}
