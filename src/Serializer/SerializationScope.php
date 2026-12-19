<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Serializer;

use ApiPlatform\Metadata\CollectionOperationInterface;

final class SerializationScope
{
    /**
     * JSON-LD normalizes each row of a collection with `operation` unset and only `root_operation`
     * kept, so a normalizer that reads `operation` alone takes every listing for a single item.
     *
     * @param array<array-key, mixed> $context
     */
    public static function isCollectionRequest(array $context): bool
    {
        return ($context['root_operation'] ?? $context['operation'] ?? null) instanceof CollectionOperationInterface;
    }

    private function __construct()
    {
    }
}
