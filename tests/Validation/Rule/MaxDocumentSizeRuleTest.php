<?php

declare(strict_types=1);

namespace App\Tests\Validation\Rule;

use App\Document\Document;
use App\Validation\Rule\MaxDocumentSizeRule;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class MaxDocumentSizeRuleTest extends TestCase
{
    public function testContentExactlyAtTheLimitPasses(): void
    {
        $result = (new MaxDocumentSizeRule(5))->validate($this->documentWithContent('12345'));

        self::assertTrue($result->isValid());
    }

    public function testEmptyContentPasses(): void
    {
        self::assertTrue((new MaxDocumentSizeRule(1))->validate($this->documentWithContent(''))->isValid());
    }

    public function testContentOverTheLimitFails(): void
    {
        $result = (new MaxDocumentSizeRule(5))->validate($this->documentWithContent('123456'));

        self::assertSame(['Document size is 6 bytes; the maximum allowed is 5 bytes.'], $result->getErrors());
    }

    public function testSizeIsCountedInBytesNotCharacters(): void
    {
        // "é" is one character but two bytes in UTF-8.
        $result = (new MaxDocumentSizeRule(3))->validate($this->documentWithContent('éé'));

        self::assertFalse($result->isValid());
    }

    public function testItRejectsALimitBelowOneByte(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new MaxDocumentSizeRule(0);
    }

    private function documentWithContent(string $content): Document
    {
        return new Document('doc-1', 'acme', $content);
    }
}
