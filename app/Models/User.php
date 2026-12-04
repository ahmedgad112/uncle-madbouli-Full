<?php

namespace App\Models;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Services\PermissionService;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string|null $email
 * @property string|null $username
 * @property string|null $phone
 * @property int|null $desktop_driver_id
 * @property bool $is_active
 * @property string|null $google_id
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string $role
 * @property int|null $branch_id
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Branch|null $branch
 * @property-read Role|null $roleModel
 */
#[Fillable(['name', 'email', 'username', 'phone', 'desktop_driver_id', 'is_active', 'google_id', 'password', 'role', 'branch_id'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return BelongsTo<Role, $this>
     */
    public function roleModel(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role', 'key');
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function createdOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'created_by_id');
    }

    /**
     * @return HasMany<DeliveryApiToken, $this>
     */
    public function deliveryApiTokens(): HasMany
    {
        return $this->hasMany(DeliveryApiToken::class);
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function deliveryOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'delivery_user_id');
    }

    /**
     * Non-admin staff accounts whose role is allowed to open the delivery screen.
     *
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeDeliveryStaff(Builder $query): Builder
    {
        return $query
            ->where('role', '!=', UserRole::Admin->value)
            ->whereIn('role', app(PermissionService::class)->rolesWithPermission(Permission::DeliveryAccess));
    }

    public function hasRole(UserRole|string ...$roles): bool
    {
        $values = array_map(
            fn (UserRole|string $role): string => $role instanceof UserRole ? $role->value : $role,
            $roles,
        );

        return in_array($this->role, $values, true);
    }

    public function dashboardRoute(): string
    {
        $role = $this->relationLoaded('roleModel')
            ? $this->roleModel
            : Role::query()->where('key', $this->role)->first();

        if ($role !== null) {
            return $role->dashboard_route;
        }

        $enum = UserRole::tryFrom($this->role);

        return $enum?->dashboardRoute() ?? 'admin.dashboard';
    }

    public function requiresBranch(): bool
    {
        if ($this->hasRole(UserRole::Cashier)) {
            return true;
        }

        return app(PermissionService::class)->userHas($this, 'cashier.access');
    }
}
