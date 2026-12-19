<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Functional;

use Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource\ArchiveBook;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource\SaveBook;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Service\PurgeBook;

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

    private function archive(int $id): ArchiveBook
    {
        $message = new ArchiveBook();
        $message->id = $id;

        return $message;
    }
}
