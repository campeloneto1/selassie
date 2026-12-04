<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when tenant-owned data is accessed without a current tenant.
 *
 * This is a programming error (for example, a job or command that did not
 * set the tenant). Failing loudly prevents returning data from the wrong
 * account or from all accounts.
 */
class TenantNotResolvedException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('No current tenant is set. Tenant-owned data cannot be accessed without a tenant context.');
    }
}
