<?php

namespace App\Notifications;

use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class LowStockNotification extends Notification
{
    use Queueable;

    public function __construct(public Product $product) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'product_id' => $this->product->id,
            'product_name' => $this->product->name,
            'stock_quantity' => (float) $this->product->stock_quantity,
            'low_stock_threshold' => $this->product->low_stock_threshold,
            'unit_type' => $this->product->unit_type->value,
            'message' => "مخزون منخفض: {$this->product->name} — متبقي {$this->product->stock_quantity}",
        ];
    }
}
