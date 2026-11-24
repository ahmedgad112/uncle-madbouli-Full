<?php

use App\Enums\UserRole;
use App\Models\Branch;
use App\Models\Order;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertModelExists;
use function Pest\Laravel\assertModelMissing;

test('admin can view the staff members page', function () {
    $admin = User::factory()->admin()->create();
    $branch = Branch::factory()->create();

    actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Users/Index')
            ->has('users')
            ->has('branches', 1)
            ->has('roles')
            ->where('branches.0.id', $branch->id)
            ->where('branches.0.name', $branch->name));
});

test('admin can create a staff member', function () {
    $admin = User::factory()->admin()->create();

    actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'سارة علي',
            'email' => 'sara@example.com',
            'password' => 'Staff123',
            'role' => UserRole::CallCenter->value,
        ])
        ->assertRedirect(route('admin.users.index'));

    $staff = User::query()->where('email', 'sara@example.com')->first();

    expect($staff)->not->toBeNull()
        ->and($staff->name)->toBe('سارة علي')
        ->and($staff->role)->toBe(UserRole::CallCenter->value);
});

test('an admin can be created without assigning a branch', function () {
    $admin = User::factory()->admin()->create();

    actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'مدير جديد',
            'email' => 'new.admin@example.com',
            'password' => 'Staff123',
            'role' => UserRole::Admin->value,
        ])
        ->assertRedirect(route('admin.users.index'));

    expect(User::query()->where('email', 'new.admin@example.com')->first())
        ->not->toBeNull()
        ->role->toBe(UserRole::Admin->value)
        ->branch_id->toBeNull();
});

test('creating a cashier without a branch is rejected', function () {
    $admin = User::factory()->admin()->create();

    actingAs($admin)
        ->from(route('admin.users.index'))
        ->post(route('admin.users.store'), [
            'name' => 'كاشير جديد',
            'email' => 'cashier@example.com',
            'password' => 'Staff123',
            'role' => UserRole::Cashier->value,
        ])
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHasErrors('branch_id');

    expect(User::query()->where('email', 'cashier@example.com')->exists())->toBeFalse();
});

test('creating a cashier with a branch succeeds', function () {
    $admin = User::factory()->admin()->create();
    $branch = Branch::factory()->create();

    actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'كاشير الفرع',
            'email' => 'branch.cashier@example.com',
            'password' => 'Staff123',
            'role' => UserRole::Cashier->value,
            'branch_id' => $branch->id,
        ])
        ->assertRedirect(route('admin.users.index'));

    expect(User::query()->where('email', 'branch.cashier@example.com')->first())
        ->not->toBeNull()
        ->branch_id->toBe($branch->id);
});

test('weak staff passwords are rejected with a visible error', function () {
    $admin = User::factory()->admin()->create();

    actingAs($admin)
        ->from(route('admin.users.index'))
        ->post(route('admin.users.store'), [
            'name' => 'موظف',
            'email' => 'weak@example.com',
            'password' => '123',
            'role' => UserRole::CallCenter->value,
        ])
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHasErrors('password');

    expect(User::query()->where('email', 'weak@example.com')->exists())->toBeFalse();
});

test('admin can delete a staff member', function () {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->create();

    actingAs($admin)
        ->delete(route('admin.users.destroy', $staff))
        ->assertRedirect(route('admin.users.index'));

    assertModelMissing($staff);
});

test('admin can delete a staff member who created orders', function () {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->callCenter()->create();
    $order = Order::factory()->create(['created_by_id' => $staff->id]);

    actingAs($admin)
        ->delete(route('admin.users.destroy', $staff))
        ->assertRedirect(route('admin.users.index'));

    assertModelMissing($staff);
    assertModelExists($order);
    expect($order->fresh()->created_by_id)->toBeNull();
});

test('admin cannot delete their own account', function () {
    $admin = User::factory()->admin()->create();

    actingAs($admin)
        ->delete(route('admin.users.destroy', $admin))
        ->assertForbidden();

    assertModelExists($admin);
});
