<?php

declare(strict_types=1);

namespace App\Document;

use InvalidArgumentException;

/**
 * An uploaded document. Immutable: validation never changes it.
 */
final class Document
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly string $content,
        public readonly array $metadata = [],
    ) {
        if (trim($id) === '') {
            throw new InvalidArgumentException('Document id must not be empty.');
        }

        if (trim($tenantId) === '') {
            throw new InvalidArgumentException('Document tenant id must not be empty.');
        }
    }
}
