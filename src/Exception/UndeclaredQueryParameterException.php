<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Exception;

final class UndeclaredQueryParameterException extends \LogicException
{
    public static function create(string $parameter, ?string $operationName): self
    {
        return new self(\sprintf('Query parameter "%s" is not declared under the parameters of operation "%s".', $parameter, $operationName ?? '(unnamed)'));
    }
}
