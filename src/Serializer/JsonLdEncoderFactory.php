<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Serializer;

use ApiPlatform\Serializer\JsonEncoder as ApiPlatformJsonEncoder;
use Symfony\Component\Serializer\Encoder\JsonDecode;
use Symfony\Component\Serializer\Encoder\JsonEncode;
use Symfony\Component\Serializer\Encoder\JsonEncoder;

/**
 * API Platform's `jsonld` encoder writes the float 5.0 as `5`, so the JSON type of a field follows
 * its value. The flag that prevents it is buried in the constructor of the inner encoder, hence a
 * new encoder; the other flags are API Platform's own.
 *
 * @internal
 */
final class JsonLdEncoderFactory
{
    public static function create(): ApiPlatformJsonEncoder
    {
        $options = \JSON_HEX_TAG | \JSON_HEX_APOS | \JSON_HEX_AMP | \JSON_HEX_QUOT
            | \JSON_UNESCAPED_UNICODE | \JSON_INVALID_UTF8_IGNORE | \JSON_PRESERVE_ZERO_FRACTION;

        return new ApiPlatformJsonEncoder('jsonld', new JsonEncoder(
            new JsonEncode([JsonEncode::OPTIONS => $options]),
            new JsonDecode([JsonDecode::ASSOCIATIVE => true]),
        ));
    }

    private function __construct()
    {
    }
}
