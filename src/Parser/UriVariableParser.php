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
     * An identifier, so anything below 1 is invalid.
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
     */
    public function getString(string $key): string
    {
        return $this->getStringOrNull($key) ?? throw MissingUriVariableException::create($key);
    }

    public function getStringOrNull(string $key): ?string
    {
        $value = $this->read($key);

        if (null === $value || \is_string($value)) {
            return $value;
        }

        return \is_int($value) || $value instanceof \Stringable ? (string) $value : throw InvalidParameterException::invalid($key);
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
