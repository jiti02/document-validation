<?php

declare(strict_types=1);

namespace App\Tenant;

use App\Exception\UnknownTenantException;
use App\Validation\Rule\ValidationRuleInterface;
use InvalidArgumentException;

/**
 * Keeps the rules of each tenant in memory. Enough for the demo and the tests.
 */
final class InMemoryTenantRuleProvider implements TenantRuleProviderInterface
{
    /** @var array<string, list<ValidationRuleInterface>> */
    private readonly array $rulesByTenantId;

    /**
     * @param array<string, list<ValidationRuleInterface>> $rulesByTenantId tenant id => its rules
     */
    public function __construct(array $rulesByTenantId)
    {
        $normalized = [];

        foreach ($rulesByTenantId as $tenantId => $rules) {
            foreach ($rules as $rule) {
                if (!$rule instanceof ValidationRuleInterface) {
                    throw new InvalidArgumentException(sprintf(
                        'Every rule of tenant "%s" must implement %s.',
                        $tenantId,
                        ValidationRuleInterface::class,
                    ));
                }
            }

            $normalized[(string) $tenantId] = array_values($rules);
        }

        $this->rulesByTenantId = $normalized;
    }

    public function getRulesFor(string $tenantId): array
    {
        // A tenant configured with no rules is fine; a tenant we never heard of is a configuration error.
        if (!array_key_exists($tenantId, $this->rulesByTenantId)) {
            throw UnknownTenantException::forTenantId($tenantId);
        }

        return $this->rulesByTenantId[$tenantId];
    }
}
