<?php

declare(strict_types=1);

namespace App\Validation\Rule;

use App\Document\Document;
use App\Validation\ValidationResult;
use InvalidArgumentException;

/**
 * Rejects documents whose content is larger than the allowed number of bytes.
 */
final class MaxDocumentSizeRule implements ValidationRuleInterface
{
    public function __construct(private readonly int $maxBytes)
    {
        if ($maxBytes < 1) {
            throw new InvalidArgumentException('Maximum document size must be at least 1 byte.');
        }
    }

    public function validate(Document $document): ValidationResult
    {
        // strlen() counts bytes, which is what a storage or upload limit means.
        $sizeInBytes = strlen($document->content);

        if ($sizeInBytes <= $this->maxBytes) {
            return ValidationResult::valid();
        }

        return ValidationResult::invalid(
            sprintf('Document size is %d bytes; the maximum allowed is %d bytes.', $sizeInBytes, $this->maxBytes),
        );
    }
}
