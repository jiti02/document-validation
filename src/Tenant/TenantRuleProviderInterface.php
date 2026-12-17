<?php

declare(strict_types=1);

namespace App\Tenant;

use App\Exception\UnknownTenantException;
use App\Validation\Rule\ValidationRuleInterface;

/**
 * Knows which validation rules each tenant has configured.
 *
 * The validator depends on this interface, so rules can later come from a database
 * or a configuration file without touching the validator.
 */
interface TenantRuleProviderInterface
{
    /**
     * @return list<ValidationRuleInterface>
     *
     * @throws UnknownTenantException when the tenant was never configured
     */
    public function getRulesFor(string $tenantId): array;
}
