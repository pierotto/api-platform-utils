<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\DependencyInjection;

use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * @internal
 */
final readonly class CheckJsonLdFormatPass implements CompilerPassInterface
{
    public const string ENCODER = 'pierotto_api_platform_utils.jsonld_encoder';

    public function process(ContainerBuilder $container): void
    {
        if ($container->hasDefinition(self::ENCODER) && !$container->has('api_platform.jsonld.encoder')) {
            throw new InvalidConfigurationException('The option "api_platform_utils.preserve_zero_fraction" needs the "jsonld" format, which is not among "api_platform.formats".');
        }
    }
}
