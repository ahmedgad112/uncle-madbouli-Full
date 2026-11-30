<?php

use App\Models\Addon;
use App\Models\User;

test('admin can see the addons page', function () {
    $admin = User::factory()->admin()->create();
    Addon::query()->create(['name' => 'جبنة موتزاريلا', 'price' => 30, 'sort_order' => 1, 'is_active' => true]);

    $this->actingAs($admin)
        ->get(route('admin.addons.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Addons/Index')
            ->has('addons', 1)
            ->where('addons.0.name', 'جبنة موتزاريلا'));
});

test('admin can create, update and delete an addon', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.addons.store'), [
            'name' => 'صوص سبايسي',
            'price' => 15,
            'sort_order' => 2,
            'is_active' => true,
        ])
        ->assertRedirect(route('admin.addons.index'));

    $addon = Addon::query()->where('name', 'صوص سبايسي')->firstOrFail();

    expect((float) $addon->price)->toBe(15.0);

    $this->actingAs($admin)
        ->put(route('admin.addons.update', $addon), [
            'name' => 'صوص سبايسي كبير',
            'price' => 20,
            'sort_order' => 2,
            'is_active' => false,
        ])
        ->assertRedirect(route('admin.addons.index'));

    $addon->refresh();

    expect($addon->name)->toBe('صوص سبايسي كبير')
        ->and((float) $addon->price)->toBe(20.0)
        ->and($addon->is_active)->toBeFalse();

    $this->actingAs($admin)
        ->delete(route('admin.addons.destroy', $addon))
        ->assertRedirect(route('admin.addons.index'));

    expect(Addon::query()->whereKey($addon->id)->exists())->toBeFalse();
});

test('addon price is required', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.addons.store'), [
            'name' => 'صوص',
            'is_active' => true,
        ])
        ->assertSessionHasErrors('price');

    expect(Addon::query()->count())->toBe(0);
});

test('user without products permissions cannot manage addons', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.addons.index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->post(route('admin.addons.store'), [
            'name' => 'صوص',
            'price' => 10,
            'is_active' => true,
        ])
        ->assertForbidden();

    expect(Addon::query()->count())->toBe(0);
});
