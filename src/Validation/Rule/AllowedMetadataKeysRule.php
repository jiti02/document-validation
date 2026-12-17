<?php

declare(strict_types=1);

namespace App\Validation\Rule;

use App\Document\Document;
use App\Validation\ValidationResult;
use InvalidArgumentException;

/**
 * Rejects documents that carry metadata keys outside the tenant's allowed list.
 */
final class AllowedMetadataKeysRule implements ValidationRuleInterface
{
    /** @var list<string> */
    private readonly array $allowedKeys;

    /**
     * @param list<string> $allowedKeys
     */
    public function __construct(array $allowedKeys)
    {
        if ($allowedKeys === []) {
            throw new InvalidArgumentException('At least one allowed metadata key must be given.');
        }

        foreach ($allowedKeys as $key) {
            if (!is_string($key) || trim($key) === '') {
                throw new InvalidArgumentException('Allowed metadata keys must be non-empty strings.');
            }
        }

        $this->allowedKeys = array_values(array_unique($allowedKeys));
    }

    public function validate(Document $document): ValidationResult
    {
        $metadataKeys = array_map('strval', array_keys($document->metadata));
        $unexpectedKeys = array_values(array_diff($metadataKeys, $this->allowedKeys));

        if ($unexpectedKeys === []) {
            return ValidationResult::valid();
        }

        return ValidationResult::invalid(
            ...array_map(
                static fn (string $key): string => sprintf('Metadata key "%s" is not allowed.', $key),
                $unexpectedKeys,
            ),
        );
    }
}
