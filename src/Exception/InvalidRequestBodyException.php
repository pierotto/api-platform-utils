<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Exception;

use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class InvalidRequestBodyException extends BadRequestHttpException
{
    public static function create(): self
    {
        return new self('The request body must be an object or an array.');
    }
}
