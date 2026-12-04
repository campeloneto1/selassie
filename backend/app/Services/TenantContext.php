<?php

namespace App\Services;

use App\Exceptions\TenantNotResolvedException;
use App\Models\Tenant;
use Illuminate\Container\Attributes\Scoped;

/**
 * Holds the tenant (account) of the current request, job or command.
 *
 * Scoped: a fresh instance per request and per queued job.
 */
#[Scoped]
final class TenantContext
{
    private ?Tenant $tenant = null;

    public function set(Tenant $tenant): void
    {
        $this->tenant = $tenant;
    }

    public function clear(): void
    {
        $this->tenant = null;
    }

    public function check(): bool
    {
        return $this->tenant !== null;
    }

    /**
     * @throws TenantNotResolvedException
     */
    public function get(): Tenant
    {
        return $this->tenant ?? throw new TenantNotResolvedException;
    }

    /**
     * @throws TenantNotResolvedException
     */
    public function id(): int
    {
        return $this->get()->getKey();
    }

    /**
     * Run a callback with the given tenant as the current one, restoring the
     * previous tenant afterwards. Use it in jobs, commands and seeders.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public function run(Tenant $tenant, callable $callback): mixed
    {
        $previous = $this->tenant;
        $this->tenant = $tenant;

        try {
            return $callback();
        } finally {
            $this->tenant = $previous;
        }
    }
}
