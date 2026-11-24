<?php

use App\Models\Customer;
use Illuminate\Support\Facades\DB;

test('customer personal data is stored encrypted and readable through eloquent', function () {
    $customer = Customer::factory()->create([
        'phone' => '01012345678',
        'secondary_phone' => '01111111111',
        'email' => 'secret@example.com',
        'address' => 'القاهرة، المعادي',
        'notes' => 'ملاحظات خاصة',
    ]);

    $row = DB::table('customers')->where('id', $customer->id)->first();

    expect($row)->not->toBeNull()
        ->and($row->phone)->not->toBe('01012345678')
        ->and($row->secondary_phone)->not->toBe('01111111111')
        ->and($row->email)->not->toBe('secret@example.com')
        ->and($row->address)->not->toBe('القاهرة، المعادي')
        ->and($row->notes)->not->toBe('ملاحظات خاصة');

    $customer->refresh();

    expect($customer->phone)->toBe('01012345678')
        ->and($customer->secondary_phone)->toBe('01111111111')
        ->and($customer->email)->toBe('secret@example.com')
        ->and($customer->address)->toBe('القاهرة، المعادي')
        ->and($customer->notes)->toBe('ملاحظات خاصة');
});

test('customers can be found by encrypted phone or email using blind indexes', function () {
    $customer = Customer::factory()->create([
        'phone' => '01099998888',
        'secondary_phone' => '01222223333',
        'email' => 'find.me@example.com',
    ]);

    expect(Customer::findByPrimaryPhone('01099998888')?->is($customer))->toBeTrue()
        ->and(Customer::findByAnyPhone('01222223333')?->is($customer))->toBeTrue()
        ->and(Customer::findByEmail('find.me@example.com')?->is($customer))->toBeTrue()
        ->and(Customer::findByPrimaryPhone('00000000000'))->toBeNull();
});

test('customer login still authenticates against the encrypted phone', function () {
    Customer::factory()->create([
        'phone' => '01055554444',
        'password' => 'password123',
    ]);

    $this->post(route('customer.login.store'), [
        'phone' => '01055554444',
        'password' => 'password123',
    ])->assertRedirect(route('storefront.menu'));

    $this->assertAuthenticated('customer');
});
