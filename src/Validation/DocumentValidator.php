<?php

declare(strict_types=1);

namespace App\Validation;

use App\Document\Document;
use App\Exception\UnknownTenantException;
use App\Tenant\TenantRuleProviderInterface;

/**
 * Validates a document against the rules of its tenant.
 *
 * Every rule runs, so the result lists all the problems of the document at once.
 */
final class DocumentValidator
{
    public function __construct(private readonly TenantRuleProviderInterface $ruleProvider)
    {
    }

    /**
     * @throws UnknownTenantException when the document belongs to a tenant with no configuration
     */
    public function validate(Document $document): ValidationResult
    {
        $result = ValidationResult::valid();

        foreach ($this->ruleProvider->getRulesFor($document->tenantId) as $rule) {
            $result = $result->merge($rule->validate($document));
        }

        return $result;
    }
}
