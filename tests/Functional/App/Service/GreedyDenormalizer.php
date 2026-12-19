<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Functional\App\Service;

use Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource\Greedy;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

/**
 * An application denormalizer with a high priority that takes everything for itself.
 */
#[AsTaggedItem(priority: 900)]
final readonly class GreedyDenormalizer implements DenormalizerInterface
{
    public function denormalize(mixed $data, string $type, ?string $format = null, array $context = []): Greedy
    {
        $greedy = new Greedy();
        $greedy->id = \is_array($data) && \is_int($data['id'] ?? null) ? $data['id'] : null;

        return $greedy;
    }

    public function supportsDenormalization(mixed $data, string $type, ?string $format = null, array $context = []): bool
    {
        return Greedy::class === $type;
    }

    public function getSupportedTypes(?string $format): array
    {
        return [Greedy::class => true];
    }
}
