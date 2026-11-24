<?php

use App\Models\Branch;
use App\Models\Governorate;
use App\Models\User;

test('admin can view branches page with governorates', function () {
    $admin = User::factory()->admin()->create();
    $governorate = Governorate::factory()->create(['name' => 'الغربية']);
    Branch::factory()->create([
        'name' => 'فرع طنطا',
        'governorate_id' => $governorate->id,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.branches.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Branches/Index')
            ->has('branches', 1)
            ->where('branches.0.name', 'فرع طنطا')
            ->where('branches.0.governorate_id', $governorate->id)
            ->where('branches.0.governorate', 'الغربية')
            ->has('branches.0.map_url')
            ->has('governorates', 1)
            ->where('governorates.0.name', 'الغربية'));
});

test('admin can create a branch with a governorate', function () {
    $admin = User::factory()->admin()->create();
    $governorate = Governorate::factory()->create(['name' => 'القاهرة']);

    $this->actingAs($admin)
        ->post(route('admin.branches.store'), [
            'name' => 'فرع مدينة نصر',
            'phone' => '0222701234',
            'address' => 'شارع مصطفى النحاس',
            'map_url' => 'https://maps.app.goo.gl/nasr-city',
            'governorate_id' => $governorate->id,
            'is_active' => true,
        ])
        ->assertRedirect(route('admin.branches.index'));

    $branch = Branch::query()->where('name', 'فرع مدينة نصر')->first();

    expect($branch)->not->toBeNull()
        ->and($branch->governorate_id)->toBe($governorate->id)
        ->and($branch->phone)->toBe('0222701234')
        ->and($branch->map_url)->toBe('https://maps.app.goo.gl/nasr-city');
});

test('creating a branch rejects an invalid map url', function () {
    $admin = User::factory()->admin()->create();
    $governorate = Governorate::factory()->create();

    $this->actingAs($admin)
        ->from(route('admin.branches.index'))
        ->post(route('admin.branches.store'), [
            'name' => 'فرع التجمع',
            'map_url' => 'not-a-url',
            'governorate_id' => $governorate->id,
            'is_active' => true,
        ])
        ->assertRedirect(route('admin.branches.index'))
        ->assertSessionHasErrors('map_url');
});

test('creating a branch requires a governorate', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->from(route('admin.branches.index'))
        ->post(route('admin.branches.store'), [
            'name' => 'فرع بدون محافظة',
            'is_active' => true,
        ])
        ->assertRedirect(route('admin.branches.index'))
        ->assertSessionHasErrors('governorate_id');

    expect(Branch::query()->where('name', 'فرع بدون محافظة')->exists())->toBeFalse();
});

test('admin can update a branch governorate', function () {
    $admin = User::factory()->admin()->create();
    $cairo = Governorate::factory()->create(['name' => 'القاهرة']);
    $giza = Governorate::factory()->create(['name' => 'الجيزة']);
    $branch = Branch::factory()->create([
        'name' => 'فرع الدقي',
        'governorate_id' => $cairo->id,
    ]);

    $this->actingAs($admin)
        ->put(route('admin.branches.update', $branch), [
            'name' => 'فرع الدقي',
            'phone' => $branch->phone,
            'address' => $branch->address,
            'map_url' => 'https://maps.google.com/?q=Dokki',
            'governorate_id' => $giza->id,
            'is_active' => true,
        ])
        ->assertRedirect(route('admin.branches.index'));

    expect($branch->fresh())
        ->governorate_id->toBe($giza->id)
        ->map_url->toBe('https://maps.google.com/?q=Dokki');
});
