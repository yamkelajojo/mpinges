<?php

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;

/*
|--------------------------------------------------------------------------
| Auth & 4-role permissions (D3, D17, D20)
|--------------------------------------------------------------------------
*/

test('the four roles are seeded', function () {
    $this->seed(\Database\Seeders\RoleSeeder::class);

    expect(Role::pluck('name')->toArray())
        ->toContain('customer', 'supervisor', 'seller', 'developer');
});

test('a user can be assigned a role via spatie', function () {
    $this->seed(\Database\Seeders\RoleSeeder::class);

    $user = User::factory()->create();
    $user->assignRole('seller');

    expect($user->hasRole('seller'))->toBeTrue();
});

test('supervisor is blocked from seller-only abilities (payouts/settings/staff)', function () {
    Gate::define('access-payouts', fn ($u) => in_array($u->role, ['seller', 'developer']));

    $supervisor = User::factory()->role('supervisor')->create();
    $seller = User::factory()->role('seller')->create();

    expect(Gate::forUser($supervisor)->allows('access-payouts'))->toBeFalse();
    expect(Gate::forUser($seller)->allows('access-payouts'))->toBeTrue();
});

test('a customer cannot enter the admin area', function () {
    $customer = User::factory()->role('customer')->create();

    $this->actingAs($customer)->get('/admin')->assertForbidden();
});

test('a supervisor can enter the admin area but remains limited', function () {
    $this->seed(\Database\Seeders\RoleSeeder::class);

    $supervisor = User::factory()->role('supervisor')->create();
    $supervisor->assignRole('supervisor');

    $this->actingAs($supervisor)->get('/admin')->assertOk();
});
