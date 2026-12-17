<?php

declare(strict_types=1);

namespace App\Tests\Validation\Rule;

use App\Document\Document;
use App\Validation\Rule\ProhibitedWordsRule;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ProhibitedWordsRuleTest extends TestCase
{
    public function testCleanContentPasses(): void
    {
        $result = (new ProhibitedWordsRule(['spam']))->validate($this->documentWithContent('A normal report.'));

        self::assertTrue($result->isValid());
    }

    public function testItFindsAWordRegardlessOfCase(): void
    {
        $result = (new ProhibitedWordsRule(['spam']))->validate($this->documentWithContent('This is SPAM!'));

        self::assertSame(['Document content contains the prohibited word "spam".'], $result->getErrors());
    }

    public function testItMatchesWholeWordsOnly(): void
    {
        $result = (new ProhibitedWordsRule(['class']))->validate($this->documentWithContent('A classic example.'));

        self::assertTrue($result->isValid());
    }

    public function testItReportsEachProhibitedWordOnce(): void
    {
        $rule = new ProhibitedWordsRule(['spam', 'scam', 'fraud']);

        $result = $rule->validate($this->documentWithContent('spam, spam and a scam'));

        self::assertSame(
            [
                'Document content contains the prohibited word "spam".',
                'Document content contains the prohibited word "scam".',
            ],
            $result->getErrors(),
        );
    }

    public function testItHandlesNonAsciiWords(): void
    {
        $rule = new ProhibitedWordsRule(['înșelătorie']);

        $result = $rule->validate($this->documentWithContent('O ÎNȘELĂTORIE.'));

        self::assertFalse($result->isValid());
    }

    public function testItTreatsSpecialCharactersInAWordLiterally(): void
    {
        $rule = new ProhibitedWordsRule(['a.b']);

        self::assertTrue($rule->validate($this->documentWithContent('axb'))->isValid());
        self::assertFalse($rule->validate($this->documentWithContent('see a.b here'))->isValid());
    }

    public function testContentThatIsNotValidUtf8Fails(): void
    {
        $result = (new ProhibitedWordsRule(['spam']))->validate($this->documentWithContent("\xC3\x28"));

        self::assertSame(
            ['Document content is not valid UTF-8 and cannot be checked for words.'],
            $result->getErrors(),
        );
    }

    public function testItRejectsAnEmptyWordList(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new ProhibitedWordsRule([]);
    }

    public function testItRejectsABlankWord(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new ProhibitedWordsRule(['spam', '']);
    }

    private function documentWithContent(string $content): Document
    {
        return new Document('doc-1', 'acme', $content);
    }
}
