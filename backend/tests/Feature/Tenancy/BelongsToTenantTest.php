<?php

use App\Exceptions\TenantNotResolvedException;
use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Services\TenantContext;
use Tests\Fixtures\TenantOwnedRecord;

beforeEach(function () {
    TenantOwnedRecord::createTable();

    $this->context = app(TenantContext::class);
    $this->tenantA = Tenant::factory()->create();
    $this->tenantB = Tenant::factory()->create();
});

afterEach(function () {
    app(TenantContext::class)->clear();
    TenantOwnedRecord::dropTable();
});

test('queries only return records of the current tenant', function () {
    $this->context->run($this->tenantA, fn () => TenantOwnedRecord::create(['name' => 'A1']));
    $this->context->run($this->tenantB, fn () => TenantOwnedRecord::create(['name' => 'B1']));

    $this->context->set($this->tenantA);

    expect(TenantOwnedRecord::pluck('name')->all())->toBe(['A1']);
});

test('a record of another tenant cannot be found by id', function () {
    $recordOfB = $this->context->run($this->tenantB, fn () => TenantOwnedRecord::create(['name' => 'B1']));

    $this->context->set($this->tenantA);

    expect(TenantOwnedRecord::find($recordOfB->id))->toBeNull();
});

test('tenant_id is filled automatically on create', function () {
    $this->context->set($this->tenantA);

    $record = TenantOwnedRecord::create(['name' => 'A1']);

    expect($record->tenant_id)->toBe($this->tenantA->id);
});

test('creating a record for another tenant is refused', function () {
    $this->context->set($this->tenantA);

    TenantOwnedRecord::create(['name' => 'X', 'tenant_id' => $this->tenantB->id]);
})->throws(LogicException::class);

test('moving a record to another tenant is refused', function () {
    $this->context->set($this->tenantA);
    $record = TenantOwnedRecord::create(['name' => 'A1']);

    $record->update(['tenant_id' => $this->tenantB->id]);
})->throws(LogicException::class);

test('querying without a current tenant fails', function () {
    TenantOwnedRecord::query()->get();
})->throws(TenantNotResolvedException::class);

test('creating without a current tenant fails', function () {
    TenantOwnedRecord::create(['name' => 'X']);
})->throws(TenantNotResolvedException::class);

test('the tenant filter is only removed when explicitly requested', function () {
    $this->context->run($this->tenantA, fn () => TenantOwnedRecord::create(['name' => 'A1']));
    $this->context->run($this->tenantB, fn () => TenantOwnedRecord::create(['name' => 'B1']));

    $all = TenantOwnedRecord::withoutGlobalScope(TenantScope::class)->orderBy('name')->pluck('name')->all();

    expect($all)->toBe(['A1', 'B1']);
});

test('run restores the previous tenant afterwards', function () {
    $this->context->set($this->tenantA);

    $inside = $this->context->run($this->tenantB, fn () => $this->context->id());

    expect($inside)->toBe($this->tenantB->id)
        ->and($this->context->id())->toBe($this->tenantA->id);
});

test('the record belongs to its tenant', function () {
    $this->context->set($this->tenantA);

    $record = TenantOwnedRecord::create(['name' => 'A1']);

    expect($record->tenant->is($this->tenantA))->toBeTrue();
});
