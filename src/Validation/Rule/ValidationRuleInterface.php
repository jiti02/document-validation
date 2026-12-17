<?php

declare(strict_types=1);

namespace App\Validation\Rule;

use App\Document\Document;
use App\Validation\ValidationResult;

/**
 * One check a tenant can enable for its documents.
 *
 * A new rule is a new class that implements this interface; the validator does not change.
 */
interface ValidationRuleInterface
{
    public function validate(Document $document): ValidationResult;
}
