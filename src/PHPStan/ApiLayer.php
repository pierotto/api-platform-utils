<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\PHPStan;

use ApiPlatform\State\ProcessorInterface;
use ApiPlatform\State\ProviderInterface;
use PHPStan\Analyser\Scope;

/**
 * Where the raw input must not be read: in the configured paths, and in every provider and
 * processor wherever it lives.
 */
final readonly class ApiLayer
{
    /**
     * @param list<string> $paths `fnmatch()` patterns of absolute paths
     * @param list<string> $excludePaths `fnmatch()` patterns of absolute paths
     */
    public function __construct(
        private array $paths,
        private array $excludePaths,
    ) {
    }

    public function contains(Scope $scope): bool
    {
        $file = \str_replace('\\', '/', $scope->getFile());
        if (self::matches($file, $this->excludePaths)) {
            return false;
        }

        $class = $scope->getClassReflection();

        return self::matches($file, $this->paths)
            || (null !== $class && ($class->is(ProviderInterface::class) || $class->is(ProcessorInterface::class)));
    }

    /**
     * @param list<string> $patterns
     */
    private static function matches(string $file, array $patterns): bool
    {
        return \array_any($patterns, static fn (string $pattern): bool => \fnmatch($pattern, $file));
    }
}
