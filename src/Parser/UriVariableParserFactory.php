<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Parser;

final readonly class UriVariableParserFactory
{
    /**
     * @param array<array-key, mixed> $uriVariables
     */
    public function createFromUriVariables(array $uriVariables): UriVariableParser
    {
        return new UriVariableParser($uriVariables);
    }

    /**
     * For a place that gets no `$uriVariables` argument, such as a Doctrine extension.
     *
     * @param array<array-key, mixed> $context
     */
    public function createFromContext(array $context): UriVariableParser
    {
        $uriVariables = $context['uri_variables'] ?? [];

        return new UriVariableParser(\is_array($uriVariables) ? $uriVariables : []);
    }
}
