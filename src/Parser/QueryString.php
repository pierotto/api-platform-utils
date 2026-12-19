<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Parser;

use Symfony\Component\HttpFoundation\Request;

/**
 * Parses the query the way API Platform does for `$context['filters']`. `$request->query` comes
 * from PHP, which turns a dot and a space in a name into an underscore.
 *
 * @internal
 */
final class QueryString
{
    /**
     * @return array<array-key, mixed>
     */
    public static function parse(Request $request): array
    {
        $queryString = $request->server->get('QUERY_STRING');
        if (!\is_string($queryString) || '' === $queryString) {
            return $request->query->all();
        }

        $pairs = [];
        foreach (\explode('&', $queryString) as $pair) {
            [$name, $value] = \explode('=', $pair, 2) + [1 => ''];
            $name = \urldecode($name);
            if ('' === $name) {
                continue;
            }

            // The name is hidden from PHP up to its first bracket; the prefix keeps it a string.
            $length = \strcspn($name, '[');
            $pairs[] = 'x' . \bin2hex(\substr($name, 0, $length)) . \rawurlencode(\substr($name, $length)) . '=' . $value;
        }

        \parse_str(\implode('&', $pairs), $parsed);

        $values = [];
        foreach ($parsed as $name => $value) {
            $values[(string) \hex2bin(\substr((string) $name, 1))] = $value;
        }

        return $values;
    }

    private function __construct()
    {
    }
}
