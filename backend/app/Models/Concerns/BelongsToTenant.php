<?php

namespace App\Models\Concerns;

use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Services\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Isolates a model by tenant:
 * - every query is filtered by the current tenant (TenantScope);
 * - tenant_id is filled automatically on create;
 * - writing a record for another tenant, or moving a record to another
 *   tenant, is refused.
 *
 * @mixin Model
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function (Model $model): void {
            $currentTenantId = app(TenantContext::class)->id();
            $tenantId = $model->getAttribute('tenant_id');

            if ($tenantId === null) {
                $model->setAttribute('tenant_id', $currentTenantId);

                return;
            }

            if ((int) $tenantId !== $currentTenantId) {
                throw new LogicException('Cannot create a record for a tenant other than the current one.');
            }
        });

        static::updating(function (Model $model): void {
            if ($model->isDirty('tenant_id')) {
                throw new LogicException('The tenant of a record cannot be changed.');
            }
        });
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
