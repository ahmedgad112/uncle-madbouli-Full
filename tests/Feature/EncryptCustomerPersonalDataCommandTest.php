<?php

use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use ParagonIE\CipherSweet\Backend\ModernCrypto;
use ParagonIE\CipherSweet\CipherSweet as CipherSweetEngine;
use ParagonIE\CipherSweet\EncryptedRow;
use ParagonIE\CipherSweet\KeyProvider\StringProvider;

$oldKey = '1111111111111111111111111111111111111111111111111111111111111111';

/**
 * @param  array<string, mixed>  $attributes
 * @return array{0: array<string, mixed>, 1: array<string, string>}
 */
function encryptCustomerAttributesWithKey(array $attributes, string $key): array
{
    $encryptedRow = new EncryptedRow(
        new CipherSweetEngine(new StringProvider($key), new ModernCrypto),
        (new Customer)->getTable(),
    );

    Customer::configureCipherSweet($encryptedRow);
    $encryptedRow->setPermitEmpty(true);

    return $encryptedRow->prepareRowForStorage($attributes);
}

test('plaintext customer rows remain readable and do not crash the admin dashboard', function () {
    $admin = User::factory()->admin()->create();

    $customerId = DB::table('customers')->insertGetId([
        'name' => 'عميل قديم',
        'phone' => '01012345678',
        'secondary_phone' => null,
        'email' => 'old@example.com',
        'address' => 'القاهرة',
        'notes' => 'بدون تشفير',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    Order::factory()->create(['customer_id' => $customerId]);

    $customer = Customer::query()->findOrFail($customerId);

    expect($customer->phone)->toBe('01012345678')
        ->and($customer->email)->toBe('old@example.com');

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk();
});

test('the encrypt command encrypts plaintext customers and rotates rows from an old key', function () use ($oldKey) {
    $plaintextId = DB::table('customers')->insertGetId([
        'name' => 'نص عادي',
        'phone' => '01011112222',
        'secondary_phone' => '01111111111',
        'email' => 'plain@example.com',
        'address' => 'الإسكندرية',
        'notes' => 'ملاحظات',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $oldAttributes = [
        'name' => 'مفتاح قديم',
        'phone' => '01033334444',
        'secondary_phone' => null,
        'email' => 'old-key@example.com',
        'address' => 'الجيزة',
        'notes' => null,
    ];

    [$ciphertext] = encryptCustomerAttributesWithKey($oldAttributes, $oldKey);

    $rotatedId = DB::table('customers')->insertGetId([
        ...$oldAttributes,
        ...Arr::only($ciphertext, ['phone', 'secondary_phone', 'email', 'address', 'notes']),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->artisan('customers:encrypt-personal-data', [
        '--old-key' => [$oldKey],
        '--force' => true,
    ])->assertSuccessful();

    $plaintextRow = DB::table('customers')->where('id', $plaintextId)->first();
    $rotatedRow = DB::table('customers')->where('id', $rotatedId)->first();

    expect($plaintextRow)->not->toBeNull()
        ->and($plaintextRow->phone)->not->toBe('01011112222')
        ->and($plaintextRow->phone)->toStartWith('nacl:')
        ->and($rotatedRow)->not->toBeNull()
        ->and($rotatedRow->phone)->toStartWith('nacl:');

    expect(Customer::query()->findOrFail($plaintextId)->phone)->toBe('01011112222')
        ->and(Customer::query()->findOrFail($rotatedId)->phone)->toBe('01033334444')
        ->and(Customer::findByPrimaryPhone('01011112222')?->id)->toBe($plaintextId)
        ->and(Customer::findByPrimaryPhone('01033334444')?->id)->toBe($rotatedId);
});

test('the encrypt command clears ciphertext that no provided key can decrypt', function () {
    $unreadableId = DB::table('customers')->insertGetId([
        'name' => 'غير قابل للقراءة',
        'phone' => 'nacl:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA',
        'secondary_phone' => null,
        'email' => null,
        'address' => null,
        'notes' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->artisan('customers:encrypt-personal-data', [
        '--force' => true,
    ])->assertSuccessful();

    $row = DB::table('customers')->where('id', $unreadableId)->first();

    expect($row)->not->toBeNull()
        ->and($row->phone)->toBeNull();

    expect(Customer::query()->findOrFail($unreadableId)->name)->toBe('غير قابل للقراءة');
});
