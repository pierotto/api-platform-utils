<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Exception;

/**
 * A route that declares `{bookId}` cannot match a URL without one, so only a wrong `uriVariables`
 * configuration or a provider asking for an undeclared variable gets here. It stays a 500 on
 * purpose: a 400 would blame the client.
 */
final class MissingUriVariableException extends \LogicException
{
    public static function create(string $uriVariable): self
    {
        return new self(\sprintf('URI variable {%s} did not arrive. Check the uriVariables of the operation and that its route declares it.', $uriVariable));
    }
}
