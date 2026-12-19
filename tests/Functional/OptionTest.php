<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Functional;

use ApiPlatform\Metadata\Post;
use PHPUnit\Framework\Attributes\DataProvider;
use Pierotto\ApiPlatformUtils\ApiPlatformUtilsBundle;
use Pierotto\ApiPlatformUtils\Message\BodyIdentityDenormalizer;
use Pierotto\ApiPlatformUtils\Metadata\FilterSchemaMetadataCollectionFactory;
use Pierotto\ApiPlatformUtils\Serializer\IntegerTotalItemsNormalizer;
use Pierotto\ApiPlatformUtils\Serializer\JsonLdEncoderFactory;
use Pierotto\ApiPlatformUtils\Serializer\RequestBodyDenormalizer;
use Pierotto\ApiPlatformUtils\State\EmptyBodyProvider;
use Pierotto\ApiPlatformUtils\State\StrictIntegerUriVariableTransformer;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource\Greedy;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource\PlainNote;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource\RefreshCatalogue;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource\ReviewBook;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource\SaveBook;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource\Shipment;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Service\TagProvider;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Status;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;

final class OptionTest extends ApiTestCase
{
    public function testADisabledOptionRegistersNothing(): void
    {
        $optional = [
            BodyIdentityDenormalizer::class,
            EmptyBodyProvider::class,
            StrictIntegerUriVariableTransformer::class,
            FilterSchemaMetadataCollectionFactory::class,
            'pierotto_api_platform_utils.yaml_parameter_validation',
            IntegerTotalItemsNormalizer::class,
            RequestBodyDenormalizer::class,
            'pierotto_api_platform_utils.jsonld_encoder',
        ];

        self::assertSame([], \array_intersect($optional, $this->registeredServices([])));
        self::assertSame($optional, \array_values(\array_intersect($optional, $this->registeredServices([
            'strip_body_identity' => true,
            'reject_scalar_body' => true,
            'preserve_zero_fraction' => true,
            'empty_body_as_object' => true,
            'strict_integer_ids' => true,
            'validate_yaml_parameters' => true,
        ]))));
    }

    public function testTheIdOfACreateIsKeptByDefault(): void
    {
        $this->assertStatus(201, $this->request('POST', '/books', '{"id": 9, "title": "New"}', self::JSON_LD));
        self::assertSame(9, $this->savedBook()->id);
    }

    public function testTheIdentityInTheBodyIsDropped(): void
    {
        $this->boot(['strip_body_identity' => true]);

        $response = $this->request('POST', '/books', '{"@id": "/books/9", "@type": "Book", "id": 9, "title": "New"}', self::JSON_LD);

        $this->assertStatus(201, $response);
        self::assertNull($this->savedBook()->id);
        self::assertSame('New', $this->savedBook()->title);
    }

    public function testTheIdentityOfANestedObjectIsKept(): void
    {
        $this->boot(['strip_body_identity' => true]);

        $this->assertStatus(202, $this->request('POST', '/reviews', '{"book": {"@id": "/books/7"}}', self::JSON_LD));
        self::assertSame(7, $this->reviewedBookId());
    }

    public function testTheUrlStillWinsWhenTheIdentityIsDropped(): void
    {
        $this->boot(['strip_body_identity' => true]);

        $this->assertStatus(200, $this->request('PUT', '/books/5', '{"@id": "/books/9", "id": 9, "title": "New"}', self::JSON_LD));
        $this->assertStatus(200, $this->request('PATCH', '/books/6', '{"id": 9, "title": "New"}', self::MERGE_PATCH));
        self::assertSame([5, 6], \array_map(static fn (object $message): ?int => $message instanceof SaveBook ? $message->id : null, $this->handledMessages()));
    }

    public function testAStringBodyIsReadAsAnIriByDefault(): void
    {
        $response = $this->request('POST', '/books', '"/books/500"', self::JSON_LD);

        // The provider of another operation answered.
        self::assertStringContainsString('not found', \strtolower((string) $response->getContent()));
    }

    #[DataProvider('provideScalarBodies')]
    public function testAScalarBodyIsRefused(string $uri, string $method, string $body): void
    {
        $this->boot(['reject_scalar_body' => true]);

        $response = $this->request($method, $uri, $body, self::JSON_LD);

        $this->assertStatus(400, $response);
        self::assertSame('The request body must be an object or an array.', $this->json($response)['detail']);
        self::assertSame([], $this->handledMessages());
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function provideScalarBodies(): iterable
    {
        yield 'IRI' => ['/books', 'POST', '"/books/5"'];
        yield 'IRI with a URI variable' => ['/books/5', 'PUT', '"/books/5"'];
        yield 'number' => ['/books', 'POST', '5'];
        yield 'null' => ['/books', 'POST', 'null'];
    }

    public function testARelationMayStillBeAnIri(): void
    {
        $this->boot(['reject_scalar_body' => true]);

        $this->assertStatus(202, $this->request('POST', '/reviews', '{"book": "/books/7"}', self::JSON_LD));
        self::assertSame(7, $this->reviewedBookId());
    }

    public function testValuesInsideTheBodyMayBeScalar(): void
    {
        $this->boot(['reject_scalar_body' => true]);

        $this->assertStatus(202, $this->request('POST', '/shipments', '{"owner": "' . TagProvider::ID . '", "sentAt": "2026-01-02", "status": "draft", "address": {"city": "Brno"}}', self::JSON_LD));
        $message = $this->handledMessages()[0] ?? null;
        self::assertInstanceOf(Shipment::class, $message);
        self::assertSame(TagProvider::ID, (string) $message->owner);
        self::assertSame('2026-01-02', $message->sentAt?->format('Y-m-d'));
        self::assertSame(Status::Draft, $message->status);
        self::assertSame('Brno', $message->address?->city);
    }

    public function testAScalarBodyIsRefusedBeforeADenormalizerOfTheApplication(): void
    {
        $this->boot(['reject_scalar_body' => true]);

        $this->assertStatus(400, $this->request('POST', '/greedy', '"text"', self::JSON_LD));
    }

    public function testTheIdentityIsDroppedBeforeADenormalizerOfTheApplication(): void
    {
        $this->boot(['strip_body_identity' => true]);

        $this->assertStatus(202, $this->request('POST', '/greedy', '{"id": 9}', self::JSON_LD));
        self::assertEquals([new Greedy()], $this->handledMessages());
    }

    public function testTheIdentityOfAWriteWithoutMessengerIsKept(): void
    {
        $this->boot(['strip_body_identity' => true]);

        $this->assertStatus(201, $this->request('POST', '/notes', '{"id": 9}', self::JSON_LD));
        $note = $this->handledMessages()[0] ?? null;
        self::assertInstanceOf(PlainNote::class, $note);
        self::assertSame(9, $note->id);
    }

    public function testOnlyTheClassOfTheOperationLosesItsIdentity(): void
    {
        $denormalizer = new BodyIdentityDenormalizer();
        $context = ['operation' => new Post(class: SaveBook::class, messenger: true)];

        self::assertTrue($denormalizer->supportsDenormalization([], SaveBook::class, context: $context));
        self::assertFalse($denormalizer->supportsDenormalization([], SaveBook::class . '[]', context: $context));
        self::assertFalse($denormalizer->supportsDenormalization([], Greedy::class, context: $context));
    }

    public function testPreservingZeroFractionsNeedsJsonLd(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('api_platform_utils.preserve_zero_fraction');

        $this->boot(['preserve_zero_fraction' => true], format: 'json');
    }

    public function testTheEncoderStaysSafeToEmbedInHtml(): void
    {
        self::assertSame('"\\u003Ca\\u003E \\u0026 \\u0022\\u0027 á"', JsonLdEncoderFactory::create()->encode('<a> & "\' á', 'jsonld'));
    }

    public function testAWholeFloatLosesItsFractionByDefault(): void
    {
        self::assertStringContainsString('"price":5}', (string) $this->request('GET', '/books/5')->getContent());
        self::assertStringContainsString('"totalItems":1,', (string) $this->request('GET', '/books')->getContent());
    }

    public function testAWholeFloatKeepsItsFraction(): void
    {
        $this->boot(['preserve_zero_fraction' => true]);

        self::assertStringContainsString('"price":5.0}', (string) $this->request('GET', '/books/5')->getContent());
        $collection = (string) $this->request('GET', '/books')->getContent();
        self::assertStringContainsString('"price":5.0}', $collection);
        self::assertStringContainsString('"totalItems":1,', $collection);
    }

    public function testAnEmptyBodyIsA415ByDefault(): void
    {
        $this->assertStatus(415, $this->request('POST', '/catalogue/refresh'));
        $this->assertStatus(400, $this->request('POST', '/catalogue/refresh', '', self::JSON_LD));
        self::assertSame([], $this->handledMessages());
    }

    #[DataProvider('provideModes')]
    public function testAnEmptyBodyIsReadAsAnObject(bool $symfonyListeners): void
    {
        $this->boot(['empty_body_as_object' => true], $symfonyListeners);

        $this->assertStatus(202, $this->request('POST', '/catalogue/refresh'));
        $this->assertStatus(202, $this->request('POST', '/catalogue/refresh', '', self::JSON_LD));
        self::assertEquals([new RefreshCatalogue(), new RefreshCatalogue()], $this->handledMessages());
    }

    /**
     * @return iterable<string, array{bool}>
     */
    public static function provideModes(): iterable
    {
        yield 'state providers' => [false];
        yield 'event listeners' => [true];
    }

    public function testAnEmptyBodyIsStillValidated(): void
    {
        $this->boot(['empty_body_as_object' => true]);

        $this->assertStatus(422, $this->request('POST', '/books'));
        $this->assertStatus(422, $this->request('PATCH', '/books/5'));
        self::assertSame([], $this->handledMessages());
    }

    #[DataProvider('provideModes')]
    public function testAPutWithoutABodyIsRefused(bool $symfonyListeners): void
    {
        $this->boot(['empty_body_as_object' => true], $symfonyListeners);

        // Nothing in this message is required, so an empty one would pass and erase the record.
        $this->assertStatus(415, $this->request('PUT', '/shelves/01ARZ3NDEKTSV4RRFFQ69G5FAV'));
        $this->assertStatus(400, $this->request('PUT', '/shelves/01ARZ3NDEKTSV4RRFFQ69G5FAV', '', self::JSON_LD));
        self::assertSame([], $this->handledMessages());
        // An empty object the client did send is its own decision.
        $this->assertStatus(202, $this->request('PUT', '/shelves/01ARZ3NDEKTSV4RRFFQ69G5FAV', '{}', self::JSON_LD));
    }

    public function testABodyWithoutOrWithAnotherContentTypeIsStillA415(): void
    {
        $this->boot(['empty_body_as_object' => true]);

        $this->assertStatus(415, $this->request('POST', '/catalogue/refresh', '{"force": true}'));
        $this->assertStatus(415, $this->request('POST', '/catalogue/refresh', '', 'multipart/form-data; boundary=x'));
        $this->assertStatus(415, $this->request('POST', '/catalogue/refresh', '', 'application/x-www-form-urlencoded'));
        self::assertSame([], $this->handledMessages());
    }

    #[DataProvider('provideModes')]
    public function testAMalformedIntegerInTheUrlIsNotFound(bool $symfonyListeners): void
    {
        $this->boot(['strict_integer_ids' => true], $symfonyListeners);

        foreach (['5abc', 'abc', '-5', '+5', '5-0', '5%20', '%205', '5%00', '5%0A', '99999999999999999999'] as $id) {
            $this->assertStatus(404, $this->request('GET', '/books/' . $id));
            $this->assertStatus(404, $this->request('PUT', '/books/' . $id, '{"title": "New"}', self::JSON_LD));
            $this->assertStatus(404, $this->request('PATCH', '/books/' . $id, '{"title": "New"}', self::MERGE_PATCH));
            $this->assertStatus(404, $this->request('DELETE', '/books/' . $id));
            $this->assertStatus(404, $this->request('DELETE', '/books/' . $id . '/purge'));
            $this->assertStatus(404, $this->request('POST', '/books/' . $id . '/archive'));
        }

        self::assertSame([], $this->handledMessages());
    }

    #[DataProvider('provideModes')]
    public function testAValidIdentifierIsNotAffected(bool $symfonyListeners): void
    {
        $this->boot(['strict_integer_ids' => true], $symfonyListeners);

        $book = $this->request('GET', '/books/5');
        $this->assertStatus(200, $book);
        self::assertSame('/books/5', $this->json($book)['@id']);
        $this->assertStatus(200, $this->request('GET', '/shelves/01ARZ3NDEKTSV4RRFFQ69G5FAV'));
        $this->assertStatus(204, $this->request('DELETE', '/books/5'));
        self::assertCount(1, $this->handledMessages());
    }

    #[DataProvider('provideModes')]
    public function testAMalformedUlidNeverLeavesAMessageWithoutItsId(bool $symfonyListeners): void
    {
        $this->boot([], $symfonyListeners);

        $this->assertStatus(404, $this->request('PUT', '/shelves/abc', '{}', self::JSON_LD));
        self::assertSame([], $this->handledMessages());
        $this->assertStatus(202, $this->request('PUT', '/shelves/01ARZ3NDEKTSV4RRFFQ69G5FAV', '{}', self::JSON_LD));
        self::assertCount(1, $this->handledMessages());
    }

    public function testAnIriInTheBodyNamesNoOtherRecord(): void
    {
        $this->boot(['strict_integer_ids' => true]);

        $this->assertStatus(404, $this->request('POST', '/reviews', '{"book": "/books/7abc"}', self::JSON_LD));
        self::assertSame([], $this->handledMessages());
        $this->assertStatus(202, $this->request('POST', '/reviews', '{"book": "/books/7"}', self::JSON_LD));
        self::assertSame(7, $this->reviewedBookId());
    }

    /**
     * @param array<string, bool> $options
     *
     * @return list<string>
     */
    private function registeredServices(array $options): array
    {
        $container = new ContainerBuilder(new ParameterBag([
            'kernel.environment' => 'test',
            'kernel.build_dir' => \sys_get_temp_dir(),
        ]));
        $extension = new ApiPlatformUtilsBundle()->getContainerExtension();
        self::assertNotNull($extension);
        $extension->load([$options], $container);

        return \array_keys($container->getDefinitions());
    }

    private function savedBook(): SaveBook
    {
        $message = $this->handledMessages()[0] ?? null;
        self::assertInstanceOf(SaveBook::class, $message);

        return $message;
    }

    private function reviewedBookId(): ?int
    {
        $message = $this->handledMessages()[0] ?? null;
        self::assertInstanceOf(ReviewBook::class, $message);

        return $message->book?->id;
    }
}
