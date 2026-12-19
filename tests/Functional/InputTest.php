<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Functional;

use PHPUnit\Framework\Attributes\DataProvider;

final class InputTest extends ApiTestCase
{
    public function testAQueryIsReadInAProvider(): void
    {
        $response = $this->request('GET', '/query?required=0&id=5&ids=1,2&uuid=0190b5a4-7c1e-7d3a-9f00-1234567890ab&date=2026-02-28&status=draft');

        $this->assertStatus(200, $response);
        self::assertSame([
            'required' => 0,
            'id' => 5,
            'ids' => [1, 2],
            'uuid' => '0190b5a4-7c1e-7d3a-9f00-1234567890ab',
            'date' => '2026-02-28',
            'status' => 'draft',
        ], $this->json($response)['values']);
    }

    public function testMissingAndEmptyOptionalParametersAreNull(): void
    {
        $response = $this->request('GET', '/query?required=1&id=&ids=');

        $this->assertStatus(200, $response);
        self::assertSame(
            ['required' => 1, 'id' => null, 'ids' => null, 'uuid' => null, 'date' => null, 'status' => null],
            $this->json($response)['values'],
        );
    }

    #[DataProvider('provideInvalidQueries')]
    public function testAnInvalidQueryIsA400ThatNamesOnlyTheParameter(string $query, string $detail): void
    {
        $response = $this->request('GET', '/query' . $query);

        $this->assertStatus(400, $response);
        self::assertSame($detail, $this->json($response)['detail']);
        self::assertStringNotContainsString('Pierotto', (string) $response->getContent());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideInvalidQueries(): iterable
    {
        yield 'no query at all' => ['', 'Parameter "required" is required.'];
        yield 'required missing' => ['?id=1', 'Parameter "required" is required.'];
        yield 'required empty' => ['?required=', 'Parameter "required" is required.'];
        yield 'optional malformed' => ['?required=1&id=abc', 'Parameter "id" has an invalid value.'];
        yield 'optional sent as an array' => ['?required=1&id[]=5', 'Parameter "id" has an invalid value.'];
        yield 'one bad item of a list' => ['?required=1&ids=1,x', 'Parameter "ids" has an invalid value.'];
        yield 'list sent as an array' => ['?required=1&ids[]=1', 'Parameter "ids" has an invalid value.'];
        yield 'uuid' => ['?required=1&uuid=abc', 'Parameter "uuid" has an invalid value.'];
        yield 'day that does not exist' => ['?required=1&date=2024-13-99', 'Parameter "date" has an invalid value.'];
        yield 'enum' => ['?required=1&status=gone', 'Parameter "status" has an invalid value.'];
    }

    public function testAQueryIsReadInAProcessor(): void
    {
        $response = $this->request('POST', '/query?id=7');

        $this->assertStatus(200, $response);
        self::assertSame(['id' => 7], $this->json($response)['values']);
        $this->assertStatus(400, $this->request('POST', '/query?id=abc'));
        $this->assertStatus(400, $this->request('POST', '/query'));
    }

    public function testDeclaredParametersAreReadWithTheirDefaults(): void
    {
        $default = $this->request('GET', '/declared');
        $sent = $this->request('GET', '/declared?limit=3&status=published&ids[]=1&ids[]=2');

        $this->assertStatus(200, $default);
        self::assertSame(['limit' => 10, 'status' => null, 'ids' => null], $this->json($default)['values']);
        $this->assertStatus(200, $sent);
        self::assertSame(['limit' => 3, 'status' => 'published', 'ids' => [1, 2]], $this->json($sent)['values']);
    }

    public function testAnInvalidDeclaredParameterIsRefused(): void
    {
        $this->assertStatus(400, $this->request('GET', '/declared?status=gone'));
        $this->assertStatus(400, $this->request('GET', '/declared?ids[]=1&ids[]=x'));
        // API Platform checks the rest of the declared schema before the provider runs.
        $this->assertStatus(422, $this->request('GET', '/declared?limit=51'));
        $this->assertStatus(422, $this->request('GET', '/declared?limit=abc'));
    }

    public function testAnUndeclaredParameterIsA500(): void
    {
        $response = $this->request('GET', '/undeclared?page=1');

        $this->assertStatus(500, $response);
        self::assertStringNotContainsString('page', (string) $response->getContent());
    }

    public function testAMissingUriVariableIsA500ThatRevealsNothing(): void
    {
        $response = $this->request('GET', '/broken-uri-variable');

        $this->assertStatus(500, $response);
        self::assertStringNotContainsString('secretName', (string) $response->getContent());
    }

    public function testAUriVariableCastToAUlidIsRead(): void
    {
        $this->assertStatus(200, $this->request('GET', '/shelves/01ARZ3NDEKTSV4RRFFQ69G5FAV'));
        $this->assertStatus(404, $this->request('GET', '/shelves/abc'));
    }

    public function testAUriVariableCastToAnIntIsRead(): void
    {
        $this->assertStatus(200, $this->request('GET', '/books/5'));
        $this->assertStatus(404, $this->request('GET', '/books/500'));
        $this->assertStatus(400, $this->request('GET', '/books/0'));
    }
}
