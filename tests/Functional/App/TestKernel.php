<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Functional\App;

use ApiPlatform\Symfony\Bundle\ApiPlatformBundle;
use Pierotto\ApiPlatformUtils\ApiPlatformUtilsBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

final class TestKernel extends Kernel
{
    use MicroKernelTrait;

    /**
     * @param array<string, bool> $options
     */
    public function __construct(
        private readonly array $options = [],
        private readonly bool $symfonyListeners = false,
        private readonly bool $messenger = true,
        private readonly string $format = 'jsonld',
    ) {
        // Without debug, so that a 500 looks the way a client sees it.
        parent::__construct('test', false);
    }

    public function registerBundles(): iterable
    {
        return [new FrameworkBundle(), new ApiPlatformBundle(), new ApiPlatformUtilsBundle()];
    }

    public function getProjectDir(): string
    {
        return \dirname(__DIR__, 3);
    }

    public function getCacheDir(): string
    {
        return $this->getProjectDir() . '/var/cache/' . self::MAJOR_VERSION . self::MINOR_VERSION . '_' . \md5(\serialize([$this->options, $this->symfonyListeners, $this->messenger, $this->format]));
    }

    public function getLogDir(): string
    {
        return $this->getProjectDir() . '/var/log';
    }

    private function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', [
            'secret' => 'test',
            'test' => true,
            'http_method_override' => false,
            'handle_all_throwables' => true,
            'php_errors' => ['log' => false],
            'router' => ['utf8' => true],
            'validation' => ['email_validation_mode' => 'html5'],
            'messenger' => $this->messenger ? ['buses' => ['messenger.bus.default' => []]] : false,
        ]);
        $container->extension('api_platform', [
            'title' => 'Test',
            'formats' => 'jsonld' === $this->format ? ['jsonld' => ['application/ld+json']] : ['json' => ['application/json']],
            'patch_formats' => ['json' => ['application/merge-patch+json']],
            'docs_formats' => 'jsonld' === $this->format ? ['jsonld' => ['application/ld+json']] : ['json' => ['application/json']],
            'messenger' => $this->messenger,
            'enable_docs' => false,
            'use_symfony_listeners' => $this->symfonyListeners,
            'serializer' => ['hydra_prefix' => false],
            'mapping' => ['paths' => [__DIR__ . '/Resource', __DIR__ . '/config']],
        ]);
        $container->extension('api_platform_utils', $this->options);

        $container->services()
            ->defaults()->autowire()->autoconfigure()
            ->load(__NAMESPACE__ . '\\Service\\', __DIR__ . '/Service/');
        $container->services()->set('logger', \Psr\Log\NullLogger::class);
    }

    private function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->import('.', 'api_platform');
    }
}
