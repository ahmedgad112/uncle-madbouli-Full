<?php

namespace App\Http\Controllers\Customer;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ProductReview;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        $customer = $request->user('customer');

        $orders = $customer->orders()
            ->with(['branch:id,name', 'items.product:id,name,unit_type'])
            ->latest()
            ->get()
            ->map(fn ($order): array => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $order->status->value,
                'status_label' => $order->status->customerLabelFor($order->fulfillment_type),
                'fulfillment_type' => $order->fulfillment_type->value,
                'fulfillment_type_label' => $order->fulfillment_type->label(),
                'can_cancel' => $order->status->isCustomerCancellable(),
                'total_amount' => $order->total_amount,
                'delivery_fee' => $order->delivery_fee,
                'subtotal' => $order->subtotal,
                'order_notes' => $order->order_notes,
                'branch_name' => $order->branch?->name,
                'created_at' => $order->created_at?->toIso8601String(),
                'items' => $order->items->map(fn ($item): array => [
                    'product_name' => $item->product?->name,
                    'unit_type' => $item->product?->unit_type?->value,
                    'quantity_or_weight' => $item->quantity_or_weight,
                    'total_price' => $item->total_price,
                ]),
            ]);

        return Inertia::render('Customer/Orders', [
            'orders' => $orders,
        ]);
    }

    public function show(Request $request, Order $order): Response
    {
        $this->ensureCustomerOwnsOrder($request, $order);

        $order->load([
            'branch:id,name',
            'deliveryUser:id,name,phone',
            'items.product:id,name,unit_type,image',
        ]);

        $reviewsByProductId = ProductReview::query()
            ->where('order_id', $order->id)
            ->get(['product_id', 'rating', 'comment'])
            ->keyBy('product_id');

        return Inertia::render('Customer/OrderShow', [
            'order' => $this->formatOrder($order, $reviewsByProductId),
        ]);
    }

    public function destroy(Request $request, Order $order): RedirectResponse
    {
        $this->ensureCustomerOwnsOrder($request, $order);

        if (! $order->status->isCustomerCancellable()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'لا يمكن إلغاء الطلب بعد بدء التجهيز.',
            ]);

            return redirect()->route('customer.orders.show', $order);
        }

        DB::transaction(function () use ($order): void {
            $order->load(['items.product']);

            $restorableItems = $order->items
                ->filter(fn ($item): bool => $item->product !== null)
                ->map(fn ($item): array => [
                    'product' => $item->product,
                    'quantity' => (float) $item->quantity_or_weight,
                ])
                ->values()
                ->all();

            app(StockService::class)->restoreForOrder($restorableItems);

            $order->delete();
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'تم حذف الطلب بنجاح.',
        ]);

        return redirect()->route('customer.orders.index');
    }

    private function ensureCustomerOwnsOrder(Request $request, Order $order): void
    {
        if ($order->customer_id !== $request->user('customer')?->id) {
            throw new AccessDeniedHttpException;
        }
    }

    /**
     * @param  Collection<int, ProductReview>  $reviewsByProductId
     * @return array<string, mixed>
     */
    private function formatOrder(Order $order, $reviewsByProductId): array
    {
        $currentIndex = $order->status->customerTimelineIndex();
        $canReview = $order->status === OrderStatus::Delivered;

        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'status' => $order->status->value,
            'status_label' => $order->status->customerLabelFor($order->fulfillment_type),
            'fulfillment_type' => $order->fulfillment_type->value,
            'fulfillment_type_label' => $order->fulfillment_type->label(),
            'payment_method' => $order->payment_method,
            'payment_method_label' => $order->payment_method_label,
            'payment_account' => $order->payment_account,
            'payment_sender_number' => $order->payment_sender_number,
            'payment_reference' => $order->payment_reference,
            'payment_proof_url' => $order->paymentProofUrl(),
            'can_cancel' => $order->status->isCustomerCancellable(),
            'can_review' => $canReview,
            'is_cancelled' => $order->status === OrderStatus::Cancelled,
            'total_amount' => $order->total_amount,
            'delivery_fee' => $order->delivery_fee,
            'subtotal' => $order->subtotal,
            'discount_code' => $order->discount_code,
            'discount_amount' => $order->discount_amount,
            'order_notes' => $order->order_notes,
            'branch_name' => $order->branch?->name,
            'delivery_user' => $order->deliveryUser ? [
                'name' => $order->deliveryUser->name,
                'phone' => $order->deliveryUser->phone,
            ] : null,
            'created_at' => $order->created_at?->toIso8601String(),
            'updated_at' => $order->updated_at?->toIso8601String(),
            'items' => $order->items->map(function ($item) use ($reviewsByProductId, $canReview): array {
                $review = $reviewsByProductId->get($item->product_id);

                return [
                    'id' => $item->id,
                    'product_id' => $item->product_id,
                    'product_name' => $item->product?->name,
                    'unit_type' => $item->product?->unit_type?->value,
                    'size_label' => $item->size_label,
                    'addons' => $item->addons ?? [],
                    'notes' => $item->notes,
                    'quantity_or_weight' => $item->quantity_or_weight,
                    'unit_price' => $item->unit_price,
                    'total_price' => $item->total_price,
                    'can_review' => $canReview && $item->product_id && $review === null,
                    'review' => $review ? [
                        'rating' => $review->rating,
                        'comment' => $review->comment,
                    ] : null,
                ];
            }),
            'timeline' => collect(OrderStatus::customerTimeline())
                ->map(fn (OrderStatus $status): array => [
                    'value' => $status->value,
                    'label' => $status->customerLabelFor($order->fulfillment_type),
                    'is_complete' => $order->status === OrderStatus::Cancelled
                        ? false
                        : ($currentIndex >= 0 && $status->customerTimelineIndex() <= $currentIndex),
                    'is_current' => $order->status === $status,
                ])
                ->values()
                ->all(),
        ];
    }
}
