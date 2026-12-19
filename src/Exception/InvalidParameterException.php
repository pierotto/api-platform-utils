<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Exception;

use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * API Platform copies the message into the response, so it names the parameter the client sent and
 * nothing else: no value, no class, no expected type.
 */
final class InvalidParameterException extends BadRequestHttpException
{
    private function __construct(
        string $message,
        public readonly string $parameter,
    ) {
        parent::__construct($message);
    }

    public static function missing(string $parameter): self
    {
        return new self(\sprintf('Parameter "%s" is required.', $parameter), $parameter);
    }

    public static function invalid(string $parameter): self
    {
        return new self(\sprintf('Parameter "%s" has an invalid value.', $parameter), $parameter);
    }
}
