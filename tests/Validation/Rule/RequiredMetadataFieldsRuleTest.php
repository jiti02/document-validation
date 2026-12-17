<?php

declare(strict_types=1);

namespace App\Tests\Validation\Rule;

use App\Document\Document;
use App\Validation\Rule\RequiredMetadataFieldsRule;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RequiredMetadataFieldsRuleTest extends TestCase
{
    public function testItPassesWhenAllRequiredFieldsAreFilledIn(): void
    {
        $rule = new RequiredMetadataFieldsRule(['author', 'language']);

        $result = $rule->validate($this->documentWithMetadata(['author' => 'Ana', 'language' => 'en']));

        self::assertTrue($result->isValid());
    }

    public function testItReportsEveryMissingField(): void
    {
        $rule = new RequiredMetadataFieldsRule(['author', 'language']);

        $result = $rule->validate($this->documentWithMetadata([]));

        self::assertSame(
            [
                'Required metadata field "author" is missing or empty.',
                'Required metadata field "language" is missing or empty.',
            ],
            $result->getErrors(),
        );
    }

    #[DataProvider('provideEmptyValues')]
    public function testAnEmptyValueCountsAsMissing(mixed $emptyValue): void
    {
        $rule = new RequiredMetadataFieldsRule(['author']);

        self::assertFalse($rule->validate($this->documentWithMetadata(['author' => $emptyValue]))->isValid());
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function provideEmptyValues(): iterable
    {
        yield 'null' => [null];
        yield 'empty string' => [''];
        yield 'blank string' => ['   '];
        yield 'empty array' => [[]];
    }

    #[DataProvider('provideFalsyButRealValues')]
    public function testFalsyButRealValuesCountAsPresent(mixed $value): void
    {
        $rule = new RequiredMetadataFieldsRule(['pages']);

        self::assertTrue($rule->validate($this->documentWithMetadata(['pages' => $value]))->isValid());
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function provideFalsyButRealValues(): iterable
    {
        yield 'zero' => [0];
        yield 'false' => [false];
        yield 'zero as string' => ['0'];
    }

    public function testItRejectsAnEmptyFieldList(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new RequiredMetadataFieldsRule([]);
    }

    public function testItRejectsABlankFieldName(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new RequiredMetadataFieldsRule(['author', ' ']);
    }

    /**
     * @param array<string, mixed> $metadata
     */
    private function documentWithMetadata(array $metadata): Document
    {
        return new Document('doc-1', 'acme', 'Hello', $metadata);
    }
}
