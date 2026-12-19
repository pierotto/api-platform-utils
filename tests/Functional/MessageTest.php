<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Functional;

use PHPUnit\Framework\Attributes\DataProvider;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource\ArchiveBook;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource\Greedy;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource\SaveBook;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource\Tag;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Service\ParcelInput;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Service\PurgeBook;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Service\TagProvider;
use Symfony\Component\Uid\Uuid;

final class MessageTest extends ApiTestCase
{
    public function testTheIdFromTheUrlWinsOverTheOneInTheBody(): void
    {
        $this->assertStatus(200, $this->request('PUT', '/books/5', '{"id": 9, "title": "New"}', self::JSON_LD));
        $message = $this->handledMessages()[0] ?? null;
        self::assertInstanceOf(SaveBook::class, $message);
        self::assertSame(5, $message->id);
        self::assertSame('New', $message->title);
    }

    public function testAPatchGetsTheIdFromTheUrl(): void
    {
        $this->assertStatus(200, $this->request('PATCH', '/books/5', '{"title": "New"}', self::MERGE_PATCH));
        $message = $this->handledMessages()[0] ?? null;
        self::assertInstanceOf(SaveBook::class, $message);
        self::assertSame(5, $message->id);
    }

    public function testAPatchWithAnotherIdInTheBodyNeverReachesTheHandler(): void
    {
        // API Platform takes the id of a PATCH body for an IRI to load.
        $this->assertStatus(400, $this->request('PATCH', '/books/5', '{"id": 9, "title": "New"}', self::MERGE_PATCH));
        self::assertSame([], $this->handledMessages());
    }

    public function testAnInvalidMessageIsA422(): void
    {
        $this->assertStatus(422, $this->request('PUT', '/books/5', '{"title": ""}', self::JSON_LD));
        self::assertSame([], $this->handledMessages());
    }

    public function testApiPlatformCastsAMalformedIntIdBeforeTheMessageSeesIt(): void
    {
        $this->assertStatus(200, $this->request('PUT', '/books/abc', '{"title": "New"}', self::JSON_LD));
        $this->assertStatus(200, $this->request('PUT', '/books/5abc', '{"title": "New"}', self::JSON_LD));

        self::assertSame([0, 5], \array_map(static fn (object $message): mixed => \get_object_vars($message)['id'], $this->handledMessages()));
    }

    public function testADeleteWithoutABodyGetsItsMessage(): void
    {
        $this->assertStatus(204, $this->request('DELETE', '/books/5'));
        self::assertEquals([$this->archive(5)], $this->handledMessages());
    }

    public function testADeletePrefersItsInputClass(): void
    {
        $this->assertStatus(204, $this->request('DELETE', '/books/5/purge'));
        $message = $this->handledMessages()[0] ?? null;
        self::assertInstanceOf(PurgeBook::class, $message);
        self::assertSame(5, $message->id);
    }

    public function testAPostThatDoesNotDeserializeGetsItsMessageWithoutABody(): void
    {
        $this->assertStatus(202, $this->request('POST', '/books/5/archive'));
        self::assertEquals([$this->archive(5)], $this->handledMessages());
    }

    public function testAPostThatDoesNotDeserializeIgnoresABody(): void
    {
        $this->assertStatus(202, $this->request('POST', '/books/5/archive', '{"id": 9}', self::JSON_LD));
        self::assertEquals([$this->archive(5)], $this->handledMessages());
    }

    #[DataProvider('provideLockedBodies')]
    public function testAMessageWhoseIdCannotBeWrittenFailsWhateverTheClientSends(string $body): void
    {
        $this->assertStatus(500, $this->request('PUT', '/locked/5', $body, self::JSON_LD));
        self::assertSame([], $this->handledMessages());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideLockedBodies(): iterable
    {
        yield 'another id' => ['{"id": 9}'];
        yield 'the same id' => ['{"id": 5}'];
        yield 'no id' => ['{}'];
    }

    public function testATextUriVariableFillsAUuidOfTheInputClass(): void
    {
        $this->assertStatus(202, $this->request('PUT', '/parcels/' . TagProvider::ID, '{}', self::JSON_LD));
        $message = $this->handledMessages()[0] ?? null;
        self::assertInstanceOf(ParcelInput::class, $message);
        self::assertSame(TagProvider::ID, (string) $message->number);

        $this->assertStatus(400, $this->request('PUT', '/parcels/abc', '{}', self::JSON_LD));
    }

    public function testAWriteWithoutMessengerIsLeftToApiPlatform(): void
    {
        $this->assertStatus(200, $this->request('PATCH', '/tags/' . TagProvider::ID, '{"slug": "new"}', self::MERGE_PATCH));
        $this->assertStatus(200, $this->request('PATCH', '/tags/by-slug/old', '{"slug": "new"}', self::MERGE_PATCH));

        self::assertEquals(\array_fill(0, 2, new Tag(Uuid::fromString(TagProvider::ID), 'new')), $this->handledMessages());
    }

    public function testTheUrlWinsOverADenormalizerOfTheApplication(): void
    {
        $this->assertStatus(202, $this->request('PUT', '/greedy/5', '{"id": 9}', self::JSON_LD));
        $message = $this->handledMessages()[0] ?? null;
        self::assertInstanceOf(Greedy::class, $message);
        self::assertSame(5, $message->id);
    }

    public function testTheBundleWorksWithoutMessenger(): void
    {
        $this->boot(messenger: false);

        $this->assertStatus(200, $this->request('GET', '/books/5'));
    }

    private function archive(int $id): ArchiveBook
    {
        $message = new ArchiveBook();
        $message->id = $id;

        return $message;
    }
}
