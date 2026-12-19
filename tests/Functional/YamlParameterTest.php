<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Functional;

use PHPUnit\Framework\Attributes\DataProvider;

final class YamlParameterTest extends ApiTestCase
{
    public function testAnArrayIsReadAsItWasSent(): void
    {
        $response = $this->request('GET', '/yaml-probe?urls[]=https://example.com/b,c&urls[]=https://example.com/a&urls[]=https://example.com/b,c');

        $this->assertStatus(200, $response);
        $urls = ['https://example.com/b,c', 'https://example.com/a', 'https://example.com/b,c'];
        self::assertSame(['declared' => $urls, 'context' => $urls, 'limit' => null], $this->json($response)['values']);
    }

    #[DataProvider('provideInvalidArrays')]
    public function testAnInvalidArrayIsRefused(string $query): void
    {
        $response = $this->request('GET', '/yaml-probe?' . $query);

        $this->assertStatus(400, $response);
        self::assertSame('Parameter "urls[]" has an invalid value.', $this->json($response)['detail']);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideInvalidArrays(): iterable
    {
        yield 'plain text' => ['urls=https://example.com/a,b'];
        yield 'empty item' => ['urls[]=a&urls[]='];
        yield 'named key' => ['urls[a]=b'];
        yield 'nested array' => ['urls[][]=a'];
    }

    public function testTheSchemaIsNotValidatedByDefault(): void
    {
        // Holds the gap of API Platform that the option fills. Once this fails, the option can go.
        $this->assertStatus(200, $this->request('GET', '/yaml-probe?limit=51'));
        $this->assertStatus(200, $this->request('GET', '/yaml-probe?urls[]=a&urls[]=a&urls[]=a&urls[]=a'));
        $this->assertStatus(200, $this->request('GET', '/yaml-probe?order[title]=foo'));
    }

    #[DataProvider('provideModes')]
    public function testTheOptionValidatesTheSchemaOfTheFilter(bool $symfonyListeners): void
    {
        $this->boot(['validate_yaml_parameters' => true], $symfonyListeners);

        $this->assertStatus(422, $this->request('GET', '/yaml-probe?order[title]=foo'));
        $this->assertStatus(422, $this->request('GET', '/yaml-probe?order[title]='));
        $this->assertStatus(422, $this->request('GET', '/yaml-probe?order[title][]=asc'));
        $this->assertStatus(200, $this->request('GET', '/yaml-probe?order[title]=desc'));
        // The schema declared in YAML wins over the one of the filter.
        $this->assertStatus(422, $this->request('GET', '/yaml-probe?order[own]=asc'));
        $this->assertStatus(200, $this->request('GET', '/yaml-probe?order[own]=up'));
    }

    #[DataProvider('provideModes')]
    public function testTheOptionValidatesTheSchema(bool $symfonyListeners): void
    {
        $this->boot(['validate_yaml_parameters' => true], $symfonyListeners);

        $this->assertStatus(422, $this->request('GET', '/yaml-probe?limit=51'));
        $this->assertStatus(422, $this->request('GET', '/yaml-probe?urls[]=a&urls[]=a&urls[]=a&urls[]=a'));
        $this->assertStatus(422, $this->request('GET', '/yaml-probe?urls=a'));
        $this->assertStatus(200, $this->request('GET', '/yaml-probe'));
        $this->assertStatus(200, $this->request('GET', '/yaml-probe?limit=50&urls[]=a&urls[]=a&urls[]=a'));
        // A parameter declared by an attribute keeps the constraints it had.
        $this->assertStatus(422, $this->request('GET', '/declared?limit=51'));
        $this->assertStatus(200, $this->request('GET', '/declared?limit=50'));
    }

    /**
     * @return iterable<string, array{bool}>
     */
    public static function provideModes(): iterable
    {
        yield 'state providers' => [false];
        yield 'event listeners' => [true];
    }
}
