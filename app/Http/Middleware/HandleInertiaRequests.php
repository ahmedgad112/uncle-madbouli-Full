<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Models\Addon;
use App\Models\Product;
use App\Models\ShopSetting;
use App\Models\User;
use App\Services\CartService;
use App\Services\PermissionService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => fn () => ($user = $request->user('web')) instanceof User
                    ? $user->loadMissing('branch')
                    : null,
                'customer' => fn () => $request->user('customer'),
                'permissions' => fn () => ($user = $request->user('web')) instanceof User
                    ? app(PermissionService::class)->forUser($user)
                    : [],
            ],
            'cart' => fn () => app(CartService::class)->summary(),
            'storefrontAddons' => fn () => Addon::query()
                ->active()
                ->get(['id', 'name', 'price'])
                ->map(fn (Addon $addon): array => [
                    'id' => $addon->id,
                    'name' => $addon->name,
                    'price' => (float) $addon->price,
                ])
                ->values()
                ->all(),
            'shopSettings' => fn () => ShopSetting::current()->applyLiveHeroStats(),
            'lowStockAlerts' => fn () => ($user = $request->user('web')) instanceof User
                && $user->hasRole(UserRole::Admin)
                ? Product::query()
                    ->where('is_available', true)
                    ->where('stock_quantity', '>', 0)
                    ->whereColumn('stock_quantity', '<=', 'low_stock_threshold', 'and')
                    ->orderBy('stock_quantity', 'asc')
                    ->limit(10)
                    ->get(['id', 'name', 'stock_quantity', 'unit_type', 'low_stock_threshold'])
                    ->map(fn (Product $product): array => [
                        'id' => $product->id,
                        'name' => $product->name,
                        'stock_quantity' => (float) $product->stock_quantity,
                        'unit_type' => $product->unit_type->value,
                        'low_stock_threshold' => $product->low_stock_threshold,
                    ])
                    ->values()
                    ->all()
                : [],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
