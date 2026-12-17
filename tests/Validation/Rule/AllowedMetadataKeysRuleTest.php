<?php

declare(strict_types=1);

namespace App\Tests\Validation\Rule;

use App\Document\Document;
use App\Validation\Rule\AllowedMetadataKeysRule;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class AllowedMetadataKeysRuleTest extends TestCase
{
    public function testItPassesWhenAllKeysAreAllowed(): void
    {
        $rule = new AllowedMetadataKeysRule(['author', 'language']);

        self::assertTrue($rule->validate($this->documentWithMetadata(['author' => 'Ana']))->isValid());
    }

    public function testADocumentWithoutMetadataPasses(): void
    {
        $rule = new AllowedMetadataKeysRule(['author']);

        self::assertTrue($rule->validate($this->documentWithMetadata([]))->isValid());
    }

    public function testItReportsEveryUnexpectedKey(): void
    {
        $rule = new AllowedMetadataKeysRule(['author']);

        $result = $rule->validate($this->documentWithMetadata(['author' => 'Ana', 'debug' => true, 'internal' => 1]));

        self::assertSame(
            ['Metadata key "debug" is not allowed.', 'Metadata key "internal" is not allowed.'],
            $result->getErrors(),
        );
    }

    public function testItRejectsAnEmptyKeyList(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new AllowedMetadataKeysRule([]);
    }

    public function testItRejectsABlankKey(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new AllowedMetadataKeysRule(['']);
    }

    /**
     * @param array<string, mixed> $metadata
     */
    private function documentWithMetadata(array $metadata): Document
    {
        return new Document('doc-1', 'acme', 'Hello', $metadata);
    }
}
