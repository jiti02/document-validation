<?php

declare(strict_types=1);

namespace App\Exception;

use RuntimeException;

/**
 * Thrown when rules are requested for a tenant that was never configured.
 */
final class UnknownTenantException extends RuntimeException
{
    public static function forTenantId(string $tenantId): self
    {
        return new self(sprintf('No validation rules are configured for tenant "%s".', $tenantId));
    }
}
