<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Parser;

use Pierotto\ApiPlatformUtils\Exception\InvalidParameterException;
use Pierotto\ApiPlatformUtils\Exception\MissingUriVariableException;
use Symfony\Component\Uid\Ulid;
use Symfony\Component\Uid\Uuid;

/**
 * API Platform casts a URI variable to the type of the identifier it links to, so it arrives as an
 * int, a `Uuid` or a `Ulid`; only an unlinked one stays a string.
 */
final readonly class UriVariableParser
{
    /**
     * @internal created by {@see UriVariableParserFactory}
     *
     * @param array<array-key, mixed> $uriVariables
     */
    public function __construct(
        private array $uriVariables,
    ) {
    }

    public function has(string $key): bool
    {
        return null !== $this->read($key);
    }

    /**
     * A numeric identifier, so anything below 1 is invalid. API Platform has already cast a
     * variable linked to an int: a malformed one arrives as 0 or as the digits it starts with.
     */
    public function getInt(string $key): int
    {
        return $this->getIntOrNull($key) ?? throw MissingUriVariableException::create($key);
    }

    public function getIntOrNull(string $key): ?int
    {
        $value = $this->read($key);

        return null === $value ? null : ValueParser::positiveInt($value) ?? throw InvalidParameterException::invalid($key);
    }

    /**
     * The format of an id is not checked: the repository answers 404 for a malformed one.
     *
     * @return non-empty-string
     */
    public function getString(string $key): string
    {
        return $this->getStringOrNull($key) ?? throw MissingUriVariableException::create($key);
    }

    /**
     * @return non-empty-string|null
     */
    public function getStringOrNull(string $key): ?string
    {
        $value = $this->read($key);

        return null === $value ? null : ValueParser::text($value) ?? throw InvalidParameterException::invalid($key);
    }

    public function getUuid(string $key): Uuid
    {
        return $this->getUuidOrNull($key) ?? throw MissingUriVariableException::create($key);
    }

    public function getUuidOrNull(string $key): ?Uuid
    {
        $value = $this->read($key);

        return null === $value ? null : ValueParser::uuid($value) ?? throw InvalidParameterException::invalid($key);
    }

    public function getUlid(string $key): Ulid
    {
        return $this->getUlidOrNull($key) ?? throw MissingUriVariableException::create($key);
    }

    public function getUlidOrNull(string $key): ?Ulid
    {
        $value = $this->read($key);

        return null === $value ? null : ValueParser::ulid($value) ?? throw InvalidParameterException::invalid($key);
    }

    private function read(string $key): mixed
    {
        $value = $this->uriVariables[$key] ?? null;

        return '' === $value ? null : $value;
    }
}
