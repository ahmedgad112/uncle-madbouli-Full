<?php

use App\Models\Area;
use App\Models\Customer;
use App\Models\Governorate;
use App\Models\User;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Validation\Rules\Password;

test('admin can add governorates and areas', function () {
    $admin = User::factory()->admin()->create();
    $cairo = Governorate::factory()->create(['name' => 'القاهرة', 'delivery_fee' => 20]);

    $this->actingAs($admin)
        ->put(route('admin.governorates.update'), [
            'governorates' => [
                [
                    'id' => $cairo->id,
                    'name' => 'القاهرة الكبرى',
                    'delivery_fee' => 20,
                    'is_active' => true,
                    'areas' => [
                        ['id' => null, 'name' => 'المعادي', 'delivery_fee' => 30, 'is_active' => true],
                        ['id' => null, 'name' => 'مدينة نصر', 'delivery_fee' => 40, 'is_active' => false],
                    ],
                ],
                [
                    'id' => null,
                    'name' => 'الإسكندرية',
                    'delivery_fee' => 45,
                    'is_active' => true,
                    'areas' => [
                        ['id' => null, 'name' => 'سموحة', 'delivery_fee' => 45, 'is_active' => true],
                    ],
                ],
            ],
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.delivery-fee.edit'));

    $alexandria = Governorate::query()->where('name', 'الإسكندرية')->firstOrFail();

    expect($cairo->fresh()->name)->toBe('القاهرة الكبرى')
        ->and($cairo->areas()->pluck('name')->all())->toBe(['المعادي', 'مدينة نصر'])
        ->and((float) $cairo->areas()->where('name', 'المعادي')->value('delivery_fee'))->toBe(30.0)
        ->and((float) $cairo->areas()->where('name', 'مدينة نصر')->value('delivery_fee'))->toBe(40.0)
        ->and($alexandria->areas()->pluck('name')->all())->toBe(['سموحة'])
        ->and((float) $alexandria->areas()->value('delivery_fee'))->toBe(45.0);

    $this->actingAs($admin)
        ->get(route('admin.delivery-fee.edit'))
        ->assertInertia(fn ($page) => $page
            ->has('governorates', 2)
            ->has('governorates.0.areas', 2));
});

test('admin can remove an area and a governorate that are not in use', function () {
    $admin = User::factory()->admin()->create();
    $cairo = Governorate::factory()->create();
    $giza = Governorate::factory()->create();
    $maadi = Area::factory()->for($cairo)->create();
    Area::factory()->for($cairo)->create(['name' => 'الزمالك']);

    $this->actingAs($admin)
        ->put(route('admin.governorates.update'), [
            'governorates' => [
                [
                    'id' => $cairo->id,
                    'delivery_fee' => 20,
                    'is_active' => true,
                    'areas' => [['id' => $maadi->id, 'name' => $maadi->name, 'delivery_fee' => 20, 'is_active' => true]],
                ],
            ],
        ])
        ->assertSessionHasNoErrors();

    expect($cairo->areas()->count())->toBe(1)
        ->and(Governorate::query()->whereKey($giza->id)->exists())->toBeFalse();
});

test('admin cannot delete governorates or areas used by customers', function () {
    $admin = User::factory()->admin()->create();
    $cairo = Governorate::factory()->create();
    $giza = Governorate::factory()->create();
    $maadi = Area::factory()->for($cairo)->create();
    Customer::factory()->create(['governorate_id' => $giza->id]);
    Customer::factory()->create(['governorate_id' => $cairo->id, 'area_id' => $maadi->id]);

    $this->actingAs($admin)
        ->put(route('admin.governorates.update'), [
            'governorates' => [
                ['id' => $cairo->id, 'delivery_fee' => 20, 'is_active' => true, 'areas' => []],
            ],
        ])
        ->assertSessionHasErrors(['governorates', 'governorates.0.areas']);

    expect(Governorate::query()->whereKey($giza->id)->exists())->toBeTrue()
        ->and(Area::query()->whereKey($maadi->id)->exists())->toBeTrue();
});

test('admin cannot save duplicate governorate or area names', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->put(route('admin.governorates.update'), [
            'governorates' => [
                [
                    'name' => 'القاهرة',
                    'delivery_fee' => 20,
                    'is_active' => true,
                    'areas' => [
                        ['name' => 'المعادي', 'delivery_fee' => 20, 'is_active' => true],
                        ['name' => 'المعادي', 'delivery_fee' => 25, 'is_active' => true],
                    ],
                ],
                ['name' => 'القاهرة', 'delivery_fee' => 20, 'is_active' => true],
            ],
        ])
        ->assertSessionHasErrors(['governorates.1.name', 'governorates.0.areas.1.name']);

    expect(Governorate::query()->count())->toBe(0);
});

test('register page lists active areas of each governorate', function () {
    $cairo = Governorate::factory()->create();
    Area::factory()->for($cairo)->create(['name' => 'المعادي']);
    Area::factory()->for($cairo)->inactive()->create(['name' => 'مخفية']);

    $this->get(route('customer.register'))
        ->assertInertia(fn ($page) => $page
            ->has('governorates.0.areas', 1)
            ->where('governorates.0.areas.0.name', 'المعادي'));
});

test('customer registration requires an area when the governorate has areas', function () {
    $cairo = Governorate::factory()->create();
    $maadi = Area::factory()->for($cairo)->create();

    $payload = [
        'name' => 'أحمد محمد',
        'phone' => '01098765432',
        'address' => 'شارع 9',
        'governorate_id' => $cairo->id,
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ];

    $this->post(route('customer.register.store'), $payload)->assertSessionHasErrors('area_id');
    $this->assertGuest('customer');

    $this->post(route('customer.register.store'), [...$payload, 'area_id' => $maadi->id])
        ->assertSessionHasNoErrors();

    expect(Customer::findByPrimaryPhone('01098765432')?->area_id)->toBe($maadi->id);
});

test('customer registration shows an Arabic message for leaked passwords', function () {
    $cairo = Governorate::factory()->create();

    $this->app->instance(UncompromisedVerifier::class, new class implements UncompromisedVerifier
    {
        public function verify($data): bool
        {
            return false;
        }
    });
    Password::defaults(fn (): ?Password => Password::min(8)->uncompromised());

    try {
        $this->post(route('customer.register.store'), [
            'name' => 'أحمد محمد',
            'phone' => '01098765432',
            'address' => 'شارع 9',
            'governorate_id' => $cairo->id,
            'password' => 'Aa123456789@',
            'password_confirmation' => 'Aa123456789@',
        ])->assertSessionHasErrors(['password' => 'كلمة المرور دي مش مقبولة. جرّب كلمة مرور تانية أطول وأعقد.']);
    } finally {
        Password::defaults(fn (): ?Password => null);
    }

    $this->assertGuest('customer');
});

test('customer registration does not require an area when the governorate has none', function () {
    $cairo = Governorate::factory()->create();

    $this->post(route('customer.register.store'), [
        'name' => 'أحمد محمد',
        'phone' => '01098765432',
        'address' => 'شارع 9',
        'governorate_id' => $cairo->id,
        'area_id' => '',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertSessionHasNoErrors();
});

test('customer cannot pick an area from another governorate or an inactive area', function () {
    $cairo = Governorate::factory()->create();
    $giza = Governorate::factory()->create();
    Area::factory()->for($cairo)->create();
    $gizaArea = Area::factory()->for($giza)->create();
    $inactiveArea = Area::factory()->for($cairo)->inactive()->create();

    $customer = Customer::factory()->create(['governorate_id' => $cairo->id]);

    $payload = [
        'name' => $customer->name,
        'phone' => $customer->phone,
        'email' => $customer->email,
        'address' => $customer->address,
        'governorate_id' => $cairo->id,
    ];

    $this->actingAs($customer, 'customer')
        ->put(route('customer.profile.update'), [...$payload, 'area_id' => $gizaArea->id])
        ->assertSessionHasErrors('area_id');

    $this->actingAs($customer, 'customer')
        ->put(route('customer.profile.update'), [...$payload, 'area_id' => $inactiveArea->id])
        ->assertSessionHasErrors('area_id');
});

test('customer can save area on profile', function () {
    $cairo = Governorate::factory()->create();
    $maadi = Area::factory()->for($cairo)->create();
    $customer = Customer::factory()->create(['governorate_id' => $cairo->id]);

    $this->actingAs($customer, 'customer')
        ->put(route('customer.profile.update'), [
            'name' => $customer->name,
            'phone' => $customer->phone,
            'email' => $customer->email,
            'address' => $customer->address,
            'governorate_id' => $cairo->id,
            'area_id' => $maadi->id,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('customer.profile'));

    expect($customer->fresh()->area_id)->toBe($maadi->id);
});

test('admin can re-add a governorate with the same name after removing the old one', function () {
    $admin = User::factory()->admin()->create();
    $kept = Governorate::factory()->create();
    Governorate::factory()->create(['name' => 'الإسكندرية']);

    $this->actingAs($admin)
        ->put(route('admin.governorates.update'), [
            'governorates' => [
                ['id' => $kept->id, 'delivery_fee' => 20, 'is_active' => true],
                ['name' => 'الاسكندرية', 'delivery_fee' => 30, 'is_active' => true],
            ],
        ])
        ->assertSessionHasNoErrors();

    expect(Governorate::query()->where('name', 'الاسكندرية')->count())->toBe(1);
});

test('admin sees a validation error for governorate names that differ only by alef form', function () {
    $admin = User::factory()->admin()->create();
    $alexandria = Governorate::factory()->create(['name' => 'الإسكندرية']);

    $this->actingAs($admin)
        ->put(route('admin.governorates.update'), [
            'governorates' => [
                ['id' => $alexandria->id, 'delivery_fee' => 20, 'is_active' => true],
                ['name' => 'الاسكندرية', 'delivery_fee' => 30, 'is_active' => true],
            ],
        ])
        ->assertSessionHasErrors('governorates.1.name');

    expect(Governorate::query()->count())->toBe(1);
});
