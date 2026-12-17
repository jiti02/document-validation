<?php

declare(strict_types=1);

namespace App\Tests\Document;

use App\Document\Document;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class DocumentTest extends TestCase
{
    public function testItExposesItsData(): void
    {
        $document = new Document('doc-1', 'acme', 'Hello', ['author' => 'Ana']);

        self::assertSame('doc-1', $document->id);
        self::assertSame('acme', $document->tenantId);
        self::assertSame('Hello', $document->content);
        self::assertSame(['author' => 'Ana'], $document->metadata);
    }

    public function testMetadataIsOptional(): void
    {
        self::assertSame([], (new Document('doc-1', 'acme', ''))->metadata);
    }

    public function testItRejectsAnEmptyId(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Document(' ', 'acme', 'Hello');
    }

    public function testItRejectsAnEmptyTenantId(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Document('doc-1', '', 'Hello');
    }
}
