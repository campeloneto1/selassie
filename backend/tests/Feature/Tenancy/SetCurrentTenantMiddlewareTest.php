<?php

use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware(['web', 'auth', 'tenant'])
        ->get('/_test/current-tenant', fn (TenantContext $context) => ['tenant_id' => $context->id()]);
});

test('the middleware sets the current tenant from the authenticated user', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/_test/current-tenant')
        ->assertOk()
        ->assertJson(['tenant_id' => $user->tenant_id]);
});

test('users of different tenants get their own tenant', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $this->actingAs($userA)->get('/_test/current-tenant')->assertJson(['tenant_id' => $userA->tenant_id]);
    $this->actingAs($userB)->get('/_test/current-tenant')->assertJson(['tenant_id' => $userB->tenant_id]);

    expect($userA->tenant_id)->not->toBe($userB->tenant_id);
});

test('a tenant lists only its own users', function () {
    $userA = User::factory()->create();
    User::factory()->create();

    expect($userA->tenant->users()->pluck('id')->all())->toBe([$userA->id]);
});
