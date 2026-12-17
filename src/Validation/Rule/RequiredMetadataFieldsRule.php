<?php

declare(strict_types=1);

namespace App\Validation\Rule;

use App\Document\Document;
use App\Validation\ValidationResult;
use InvalidArgumentException;

/**
 * Requires the given metadata fields to be present and filled in.
 */
final class RequiredMetadataFieldsRule implements ValidationRuleInterface
{
    /** @var list<string> */
    private readonly array $requiredFields;

    /**
     * @param list<string> $requiredFields
     */
    public function __construct(array $requiredFields)
    {
        if ($requiredFields === []) {
            throw new InvalidArgumentException('At least one required metadata field must be given.');
        }

        foreach ($requiredFields as $field) {
            if (!is_string($field) || trim($field) === '') {
                throw new InvalidArgumentException('Required metadata field names must be non-empty strings.');
            }
        }

        $this->requiredFields = array_values(array_unique($requiredFields));
    }

    public function validate(Document $document): ValidationResult
    {
        $result = ValidationResult::valid();

        foreach ($this->requiredFields as $field) {
            if ($this->isMissing($document->metadata, $field)) {
                $result = $result->merge(
                    ValidationResult::invalid(sprintf('Required metadata field "%s" is missing or empty.', $field)),
                );
            }
        }

        return $result;
    }

    /**
     * A field is missing when the key is absent, null, an empty array or a blank string.
     * Values such as 0 or false are real values and count as present.
     *
     * @param array<string, mixed> $metadata
     */
    private function isMissing(array $metadata, string $field): bool
    {
        $value = $metadata[$field] ?? null;

        return $value === null || $value === [] || (is_string($value) && trim($value) === '');
    }
}
