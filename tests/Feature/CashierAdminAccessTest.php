<?php

use App\Enums\OrderStatus;
use App\Models\Branch;
use App\Models\Order;
use App\Models\User;

test('admin can open cashier screen and must select a branch', function () {
    $admin = User::factory()->admin()->create();
    $branch = Branch::factory()->create(['is_active' => true]);

    $this->actingAs($admin)
        ->get(route('cashier.orders'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Cashier/Index')
            ->where('branch', null)
            ->where('canSelectBranch', true)
            ->has('branches', 1)
            ->where('branches.0.id', $branch->id)
            ->where('exitUrl', route('admin.dashboard')));
});

test('admin can select a branch and view its cashier orders', function () {
    $admin = User::factory()->admin()->create();
    $branch = Branch::factory()->create(['is_active' => true]);
    $otherBranch = Branch::factory()->create(['is_active' => true]);

    $visibleOrder = Order::factory()->for($branch)->preparing()->create();
    Order::factory()->for($otherBranch)->preparing()->create();

    $this->actingAs($admin)
        ->post(route('cashier.branch.select'), [
            'branch_id' => $branch->id,
        ])
        ->assertRedirect(route('cashier.orders'));

    $this->actingAs($admin)
        ->get(route('cashier.orders'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Cashier/Index')
            ->where('branch.id', $branch->id)
            ->has('orders', 1)
            ->where('orders.0.id', $visibleOrder->id));
});

test('admin can update order status for the selected cashier branch', function () {
    $admin = User::factory()->admin()->create();
    $branch = Branch::factory()->create(['is_active' => true]);
    $order = Order::factory()->for($branch)->preparing()->create();

    $this->actingAs($admin)
        ->withSession(['cashier_branch_id' => $branch->id])
        ->patch(route('cashier.orders.update-status', $order), [
            'status' => OrderStatus::OutForDelivery->value,
        ])
        ->assertRedirect(route('cashier.orders'));

    expect($order->fresh()->status)->toBe(OrderStatus::OutForDelivery);
});

test('admin cannot update order from a branch that is not selected', function () {
    $admin = User::factory()->admin()->create();
    $branch = Branch::factory()->create(['is_active' => true]);
    $otherBranch = Branch::factory()->create(['is_active' => true]);
    $order = Order::factory()->for($otherBranch)->preparing()->create();

    $this->actingAs($admin)
        ->withSession(['cashier_branch_id' => $branch->id])
        ->patch(route('cashier.orders.update-status', $order), [
            'status' => OrderStatus::OutForDelivery->value,
        ])
        ->assertForbidden();
});

test('admin can exit cashier screen and return to dashboard', function () {
    $admin = User::factory()->admin()->create();
    $branch = Branch::factory()->create(['is_active' => true]);

    $this->actingAs($admin)
        ->withSession(['cashier_branch_id' => $branch->id])
        ->delete(route('cashier.branch.clear'))
        ->assertRedirect(route('admin.dashboard'));

    $this->actingAs($admin)
        ->get(route('cashier.orders'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->where('branch', null)
            ->where('canSelectBranch', true));
});

test('cashier cannot select another branch', function () {
    $branch = Branch::factory()->create(['is_active' => true]);
    $otherBranch = Branch::factory()->create(['is_active' => true]);
    $cashier = User::factory()->cashier($branch)->create();

    $this->actingAs($cashier)
        ->post(route('cashier.branch.select'), [
            'branch_id' => $otherBranch->id,
        ])
        ->assertForbidden();
});
