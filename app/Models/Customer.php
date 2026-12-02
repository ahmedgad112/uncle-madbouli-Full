<?php

namespace App\Models;

use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use ParagonIE\CipherSweet\BlindIndex;
use ParagonIE\CipherSweet\EncryptedRow;
use ParagonIE\CipherSweet\Exception\InvalidCiphertextException;
use SodiumException;
use Spatie\LaravelCipherSweet\Concerns\UsesCipherSweet;
use Spatie\LaravelCipherSweet\Contracts\CipherSweetEncrypted;

/**
 * @property int $id
 * @property string $name
 * @property string|null $phone
 * @property string|null $secondary_phone
 * @property string|null $address
 * @property int|null $governorate_id
 * @property int|null $area_id
 * @property string|null $notes
 * @property string|null $email
 * @property string|null $google_id
 * @property string|null $password
 * @property string|null $remember_token
 */
#[Fillable(['name', 'phone', 'secondary_phone', 'address', 'governorate_id', 'area_id', 'notes', 'email', 'google_id', 'password'])]
#[Hidden(['password', 'remember_token'])]
class Customer extends Authenticatable implements CipherSweetEncrypted
{
    public const PHONE_INDEX = 'phone_index';

    public const SECONDARY_PHONE_INDEX = 'secondary_phone_index';

    public const EMAIL_INDEX = 'email_index';

    /** @use HasFactory<CustomerFactory> */
    use HasFactory, UsesCipherSweet;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public static function configureCipherSweet(EncryptedRow $encryptedRow): void
    {
        $encryptedRow
            ->addOptionalTextField('phone')
            ->addOptionalTextField('secondary_phone')
            ->addOptionalTextField('email')
            ->addOptionalTextField('address')
            ->addOptionalTextField('notes')
            ->addBlindIndex('phone', new BlindIndex(self::PHONE_INDEX))
            ->addBlindIndex('secondary_phone', new BlindIndex(self::SECONDARY_PHONE_INDEX))
            ->addBlindIndex('email', new BlindIndex(self::EMAIL_INDEX));
    }

    public function decryptRow(): void
    {
        try {
            $this->setRawAttributes(
                static::getCipherSweetEncryptedRow()
                    ->setPermitEmpty(config('ciphersweet.permit_empty', false))
                    ->decryptRow($this->getAttributes()),
                true,
            );
        } catch (InvalidCiphertextException|SodiumException) {
            // Plaintext legacy rows and ciphertext from another key must not crash page loads.
        }

        // CipherSweet requires this flag cleared after decrypt — otherwise later saves throw
        // RowNotDecrypted (encrypt would double-encrypt ciphertext still held in memory).
        $this->cipherSweetRowIsEncrypted = false;
    }

    public static function findByPrimaryPhone(string $phone): ?self
    {
        return static::query()
            ->whereBlind('phone', self::PHONE_INDEX, $phone)
            ->first();
    }

    public static function findByAnyPhone(string $phone): ?self
    {
        return static::query()
            ->whereBlind('phone', self::PHONE_INDEX, $phone)
            ->orWhereBlind('secondary_phone', self::SECONDARY_PHONE_INDEX, $phone)
            ->first();
    }

    public static function findByEmail(string $email): ?self
    {
        return static::query()
            ->whereBlind('email', self::EMAIL_INDEX, $email)
            ->first();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public static function updateOrCreateByPhone(string $phone, array $attributes): self
    {
        $customer = static::findByPrimaryPhone($phone);

        if ($customer) {
            $customer->update($attributes);

            return $customer;
        }

        return static::query()->create([
            'phone' => $phone,
            ...$attributes,
        ]);
    }

    /**
     * @return BelongsTo<Governorate, $this>
     */
    public function governorate(): BelongsTo
    {
        return $this->belongsTo(Governorate::class);
    }

    /**
     * @return BelongsTo<Area, $this>
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function hasActiveGovernorate(): bool
    {
        return $this->governorate?->is_active === true;
    }

    public function hasActiveArea(): bool
    {
        $this->loadMissing('area');

        return $this->area?->is_active === true
            && $this->area->governorate_id === $this->governorate_id;
    }

    public function deliveryRequiresArea(): bool
    {
        $this->loadMissing('governorate');

        if ($this->governorate?->is_active !== true) {
            return false;
        }

        return $this->governorate->areas()->active()->exists();
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * @return HasMany<ProductReview, $this>
     */
    public function productReviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }
}
