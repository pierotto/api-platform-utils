<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Functional;

use PHPUnit\Framework\TestCase;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Service\Recorder;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\TestKernel;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

abstract class ApiTestCase extends TestCase
{
    protected const string JSON_LD = 'application/ld+json';
    protected const string MERGE_PATCH = 'application/merge-patch+json';

    private ?TestKernel $kernel = null;

    protected function tearDown(): void
    {
        $this->kernel?->shutdown();
        $this->kernel = null;
    }

    /**
     * @param array<string, bool> $options
     */
    final protected function boot(array $options = [], bool $symfonyListeners = false, bool $messenger = true, string $format = 'jsonld'): TestKernel
    {
        $this->kernel?->shutdown();
        $this->kernel = new TestKernel($options, $symfonyListeners, $messenger, $format);
        $this->kernel->boot();

        return $this->kernel;
    }

    final protected function request(string $method, string $uri, ?string $body = null, ?string $contentType = null): Response
    {
        $request = Request::create($uri, $method, content: $body);
        $request->headers->set('Accept', self::JSON_LD);
        // Request::create() makes up a urlencoded Content-Type for every write.
        $request->headers->remove('Content-Type');
        $request->server->remove('CONTENT_TYPE');
        if (null !== $contentType) {
            $request->headers->set('Content-Type', $contentType);
        }

        return ($this->kernel ?? $this->boot())->handle($request);
    }

    /**
     * @return array<array-key, mixed>
     */
    final protected function json(Response $response): array
    {
        $data = \json_decode((string) $response->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return $data;
    }

    final protected function assertStatus(int $status, Response $response): void
    {
        self::assertSame($status, $response->getStatusCode(), (string) $response->getContent());
    }

    /**
     * @return list<object>
     */
    final protected function handledMessages(): array
    {
        $recorder = ($this->kernel ?? $this->boot())->getContainer()->get(Recorder::class);
        self::assertInstanceOf(Recorder::class, $recorder);

        return $recorder->messages;
    }
}
