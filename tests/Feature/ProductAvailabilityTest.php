<?php

use App\Models\Product;
use App\Models\User;

test('admin can toggle product availability off', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create(['is_available' => true]);

    $this->actingAs($admin)
        ->patch(route('admin.products.toggle-availability', $product))
        ->assertRedirect(route('admin.products.index'));

    expect($product->fresh()->is_available)->toBeFalse();
});

test('admin can toggle product availability on', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create(['is_available' => false]);

    $this->actingAs($admin)
        ->patch(route('admin.products.toggle-availability', $product))
        ->assertRedirect(route('admin.products.index'));

    expect($product->fresh()->is_available)->toBeTrue();
});

test('user without products update permission cannot toggle availability', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['is_available' => true]);

    $this->actingAs($user)
        ->patch(route('admin.products.toggle-availability', $product))
        ->assertForbidden();

    expect($product->fresh()->is_available)->toBeTrue();
});
