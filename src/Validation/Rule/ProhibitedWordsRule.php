<?php

declare(strict_types=1);

namespace App\Validation\Rule;

use App\Document\Document;
use App\Validation\ValidationResult;
use InvalidArgumentException;

/**
 * Rejects documents whose content contains one of the prohibited words.
 *
 * Matching is case-insensitive and on whole words: "spam" matches "Spam!" but not "spammer".
 */
final class ProhibitedWordsRule implements ValidationRuleInterface
{
    /** @var list<string> */
    private readonly array $prohibitedWords;

    /**
     * @param list<string> $prohibitedWords
     */
    public function __construct(array $prohibitedWords)
    {
        if ($prohibitedWords === []) {
            throw new InvalidArgumentException('At least one prohibited word must be given.');
        }

        foreach ($prohibitedWords as $word) {
            if (!is_string($word) || trim($word) === '') {
                throw new InvalidArgumentException('Prohibited words must be non-empty strings.');
            }
        }

        $this->prohibitedWords = array_values(array_unique(array_map('trim', $prohibitedWords)));
    }

    public function validate(Document $document): ValidationResult
    {
        if (!mb_check_encoding($document->content, 'UTF-8')) {
            return ValidationResult::invalid('Document content is not valid UTF-8 and cannot be checked for words.');
        }

        $result = ValidationResult::valid();

        foreach ($this->prohibitedWords as $word) {
            if ($this->contains($document->content, $word)) {
                $result = $result->merge(
                    ValidationResult::invalid(sprintf('Document content contains the prohibited word "%s".', $word)),
                );
            }
        }

        return $result;
    }

    private function contains(string $content, string $word): bool
    {
        // The word must not touch another letter, digit or underscore on either side.
        $pattern = '/(?<![\p{L}\p{N}_])' . preg_quote($word, '/') . '(?![\p{L}\p{N}_])/iu';

        return preg_match($pattern, $content) === 1;
    }
}
