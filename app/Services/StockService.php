<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Product;
use App\Models\User;
use App\Notifications\LowStockNotification;
use Illuminate\Validation\ValidationException;

class StockService
{
    public function __construct(private ActivityLogger $activityLogger) {}

    /**
     * @param  list<array{product: Product, quantity: float}>  $items
     */
    public function validateAvailability(array $items): void
    {
        foreach ($items as $item) {
            $product = $item['product'];
            $quantity = $item['quantity'];

            if (! $product->isInStock()) {
                throw ValidationException::withMessages([
                    'items' => "المنتج «{$product->name}» غير متوفر حالياً.",
                ]);
            }

            if ($quantity > (float) $product->stock_quantity) {
                throw ValidationException::withMessages([
                    'items' => "الكمية المطلوبة من «{$product->name}» تتجاوز المخزون المتاح ({$product->stock_quantity}).",
                ]);
            }
        }
    }

    public function validateCartQuantity(Product $product, float $requestedQuantity, float $currentCartQuantity = 0): void
    {
        if (! $product->is_available || ! $product->isInStock()) {
            throw ValidationException::withMessages([
                'quantity' => 'تم نفاذ الكمية.',
            ]);
        }

        $totalQuantity = $currentCartQuantity + $requestedQuantity;

        if ($totalQuantity > (float) $product->stock_quantity) {
            throw ValidationException::withMessages([
                'quantity' => "الكمية المتاحة من «{$product->name}» هي {$product->stock_quantity} فقط.",
            ]);
        }
    }

    /**
     * @param  list<array{product: Product, quantity: float}>  $items
     */
    public function decrementForOrder(array $items): void
    {
        foreach ($items as $item) {
            $this->decrement($item['product'], $item['quantity']);
        }
    }

    /**
     * @param  list<array{product: Product, quantity: float}>  $items
     */
    public function restoreForOrder(array $items): void
    {
        foreach ($items as $item) {
            $this->restore($item['product'], $item['quantity']);
        }
    }

    public function restore(Product $product, float $quantity): void
    {
        $locked = Product::query()->lockForUpdate()->findOrFail($product->id);

        $locked->update([
            'stock_quantity' => round((float) $locked->stock_quantity + $quantity, 2),
        ]);

        $this->syncAfterManualUpdate($locked->fresh());
    }

    public function decrement(Product $product, float $quantity): void
    {
        $locked = Product::query()->lockForUpdate()->findOrFail($product->id);

        $newStock = max(0, (float) $locked->stock_quantity - $quantity);

        $locked->update([
            'stock_quantity' => $newStock,
        ]);

        $this->syncLowStockState($locked->fresh());
    }

    public function syncAfterManualUpdate(Product $product, ?float $previousStock = null): void
    {
        $product->refresh();

        if ((float) $product->stock_quantity > $product->low_stock_threshold) {
            $product->updateQuietly(['low_stock_notified_at' => null]);

            return;
        }

        if ($product->isLowStock()) {
            $this->notifyAdmins($product);
        }
    }

    public function syncLowStockState(Product $product): void
    {
        if ($product->isLowStock()) {
            $this->notifyAdmins($product);
        } elseif ((float) $product->stock_quantity > $product->low_stock_threshold) {
            $product->updateQuietly(['low_stock_notified_at' => null]);
        }
    }

    private function notifyAdmins(Product $product): void
    {
        if ($product->low_stock_notified_at !== null) {
            return;
        }

        $admins = User::query()
            ->where('role', UserRole::Admin->value)
            ->get();

        foreach ($admins as $admin) {
            $admin->notify(new LowStockNotification($product));
        }

        $product->updateQuietly(['low_stock_notified_at' => now()]);

        $this->activityLogger->log(
            action: 'product.low_stock',
            description: "Low stock: {$product->name} ({$product->stock_quantity} remaining)",
            subject: $product,
            properties: [
                'threshold' => $product->low_stock_threshold,
                'stock' => (float) $product->stock_quantity,
            ],
        );
    }
}
