<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils;

use ApiPlatform\Symfony\Messenger\Processor;
use Pierotto\ApiPlatformUtils\DependencyInjection\CheckJsonLdFormatPass;
use Pierotto\ApiPlatformUtils\Message\BodyIdentityDenormalizer;
use Pierotto\ApiPlatformUtils\Message\UriVariableMessageProcessor;
use Pierotto\ApiPlatformUtils\Message\UriVariablesDenormalizer;
use Pierotto\ApiPlatformUtils\Parser\ContextRequestParserFactory;
use Pierotto\ApiPlatformUtils\Parser\QueryParserFactory;
use Pierotto\ApiPlatformUtils\Parser\UriVariableParserFactory;
use Pierotto\ApiPlatformUtils\Serializer\IntegerTotalItemsNormalizer;
use Pierotto\ApiPlatformUtils\Serializer\JsonLdEncoderFactory;
use Pierotto\ApiPlatformUtils\Serializer\RequestBodyDenormalizer;
use Pierotto\ApiPlatformUtils\State\EmptyBodyProvider;
use Pierotto\ApiPlatformUtils\State\StrictIntegerUriVariableTransformer;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

final class ApiPlatformUtilsBundle extends AbstractBundle
{
    public function build(ContainerBuilder $container): void
    {
        // Before the decorators are resolved, which would fail with an error about a service.
        $container->addCompilerPass(new CheckJsonLdFormatPass());
    }

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->booleanNode('strip_body_identity')
                    ->info('Drop id, @id and @type from the body of a write handled by Messenger.')
                    ->defaultFalse()
                ->end()
                ->booleanNode('reject_scalar_body')
                    ->info('Answer 400 to a body that is not an object or an array, instead of reading a string as an IRI.')
                    ->defaultFalse()
                ->end()
                ->booleanNode('preserve_zero_fraction')
                    ->info('Write the float 5.0 as 5.0 and not as 5 in JSON-LD.')
                    ->defaultFalse()
                ->end()
                ->booleanNode('empty_body_as_object')
                    ->info('Read a POST, PUT or PATCH without any body as {}. Needs SameSite=Lax or Strict on the cookies that sign a user in.')
                    ->defaultFalse()
                ->end()
                ->booleanNode('strict_integer_ids')
                    ->info('Answer 404 to a malformed integer in the URL, such as 5abc, instead of reading it as 5.')
                    ->defaultFalse()
                ->end()
            ->end();
    }

    /**
     * @param array<string, mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $services = $container->services();

        $services->set(ContextRequestParserFactory::class)->args([service('request_stack')]);
        $services->set(QueryParserFactory::class)->args([service(ContextRequestParserFactory::class), service('request_stack')]);
        $services->set(UriVariableParserFactory::class);

        // Above the normalizers of an application, which default to 0: the URL has the last word.
        $services->set(UriVariablesDenormalizer::class)->tag('serializer.normalizer', ['priority' => 1000]);

        // The processor exists only where Messenger is installed.
        $services->set(UriVariableMessageProcessor::class)
            ->decorate(Processor::class, null, 0, ContainerInterface::IGNORE_ON_INVALID_REFERENCE)
            ->args([service('.inner')]);

        if (true === $config['strip_body_identity']) {
            $services->set(BodyIdentityDenormalizer::class)->tag('serializer.normalizer', ['priority' => 990]);
        }

        if (true === $config['reject_scalar_body']) {
            $services->set(RequestBodyDenormalizer::class)->tag('serializer.normalizer', ['priority' => 980]);
        }

        if (true === $config['preserve_zero_fraction']) {
            $services->set(CheckJsonLdFormatPass::ENCODER, \ApiPlatform\Serializer\JsonEncoder::class)
                ->factory([JsonLdEncoderFactory::class, 'create'])
                ->decorate('api_platform.jsonld.encoder');
            $services->set(IntegerTotalItemsNormalizer::class)
                ->decorate('api_platform.hydra.normalizer.collection')
                ->args([service('.inner')]);
        }

        if (true === $config['strict_integer_ids']) {
            // Ahead of API Platform's own, which has -100: the first one that supports the value wins.
            $services->set(StrictIntegerUriVariableTransformer::class)->tag('api_platform.uri_variables.transformer', ['priority' => 100]);
        }

        if (true === $config['empty_body_as_object']) {
            $services->set(EmptyBodyProvider::class)
                ->decorate('api_platform.state_provider.content_negotiation')
                ->args([service('.inner')]);
        }
    }
}
