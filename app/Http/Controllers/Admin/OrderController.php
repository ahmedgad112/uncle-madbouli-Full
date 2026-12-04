<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FulfillmentType;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateOrderRequest;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Governorate;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\OrderFilterService;
use App\Services\ShopSettingService;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(Request $request, OrderFilterService $orderFilters): Response
    {
        $filters = $orderFilters->fromRequest($request);

        $orders = $orderFilters->apply(
            Order::query()
                ->with(['customer:id,name,phone', 'branch:id,name'])
                ->withCount('items'),
            $filters,
        )
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Order $order): array => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $order->status->value,
                'status_label' => $order->status->label(),
                'fulfillment_type' => $order->fulfillment_type->value,
                'fulfillment_type_label' => $order->fulfillment_type->label(),
                'delivery_fee' => $order->delivery_fee,
                'discount_code' => $order->discount_code,
                'discount_amount' => $order->discount_amount,
                'total_amount' => $order->total_amount,
                'created_at' => $order->created_at?->toIso8601String(),
                'customer' => $order->customer,
                'branch' => $order->branch,
                'items_count' => $order->items_count,
            ]);

        return Inertia::render('Admin/Orders/Index', [
            'orders' => $orders,
            'branches' => Branch::query()->orderBy('name')->get(['id', 'name']),
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'products' => Product::query()->orderBy('name')->get(['id', 'name']),
            'statuses' => collect(OrderStatus::cases())->map(fn (OrderStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ]),
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, Order $order, OrderFilterService $orderFilters): Response
    {
        $order->load(['customer:id,name,phone,address', 'branch:id,name', 'deliveryUser:id,name', 'items.product:id,name,unit_type']);

        return Inertia::render('Admin/Orders/Show', [
            'order' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $order->status->value,
                'status_label' => $order->status->label(),
                'fulfillment_type' => $order->fulfillment_type->value,
                'fulfillment_type_label' => $order->fulfillment_type->label(),
                'payment_method' => $order->payment_method,
                'payment_method_label' => $order->payment_method_label,
                'payment_account' => $order->payment_account,
                'payment_sender_number' => $order->payment_sender_number,
                'payment_reference' => $order->payment_reference,
                'payment_proof_url' => $order->paymentProofUrl(),
                'subtotal' => $order->subtotal,
                'delivery_fee' => $order->delivery_fee,
                'total_amount' => $order->total_amount,
                'order_notes' => $order->order_notes,
                'created_at' => $order->created_at?->toIso8601String(),
                'customer' => $order->customer,
                'branch' => $order->branch,
                'delivery_user' => $order->deliveryUser,
                'items' => $order->items->map(fn ($item): array => [
                    'id' => $item->id,
                    'product_name' => $item->product?->name,
                    'unit_type' => $item->product?->unit_type?->value,
                    'size_label' => $item->size_label,
                    'addons' => $item->addons ?? [],
                    'notes' => $item->notes,
                    'quantity_or_weight' => $item->quantity_or_weight,
                    'unit_price' => $item->unit_price,
                    'total_price' => $item->total_price,
                ]),
            ],
            'branches' => Branch::query()->orderBy('name')->get(['id', 'name']),
            'deliveryUsers' => User::query()->deliveryStaff()->orderBy('name')->get(['id', 'name']),
            'statuses' => collect(OrderStatus::cases())->map(fn (OrderStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ]),
            'filters' => $orderFilters->fromRequest($request),
        ]);
    }

    public function create(ShopSettingService $shopSettings): Response
    {
        return Inertia::render('Admin/Orders/Create', [
            'products' => Product::query()
                ->where('is_available', true)
                ->orderBy('name')
                ->get(['id', 'name', 'price', 'unit_type']),
            'branches' => Branch::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'phone', 'address']),
            'default_delivery_fee' => $shopSettings->deliveryFee(),
            'governorates' => Governorate::toOptions(),
        ]);
    }

    public function store(StoreOrderRequest $request, ShopSettingService $shopSettings): RedirectResponse
    {
        $validatedItems = $request->validatedItems();
        $subtotal = round(collect($validatedItems)->sum('total_price'), 2);
        $fulfillmentType = FulfillmentType::from($request->validated('fulfillment_type'));
        $deliveryFee = $fulfillmentType === FulfillmentType::Pickup
            ? 0.0
            : round((float) $request->validated('delivery_fee', $shopSettings->deliveryFee()), 2);
        $branchId = $request->validated('branch_id');
        $status = match (true) {
            $fulfillmentType === FulfillmentType::Pickup => OrderStatus::Assigned,
            filled($branchId) => OrderStatus::Assigned,
            default => OrderStatus::Pending,
        };

        app(StockService::class)->validateAvailability(
            collect($validatedItems)->map(fn (array $item): array => [
                'product' => $item['product'],
                'quantity' => $item['quantity'],
            ])->all(),
        );

        $order = DB::transaction(function () use ($request, $validatedItems, $subtotal, $deliveryFee, $branchId, $fulfillmentType, $status): Order {
            $order = Order::query()->create([
                'order_number' => Order::generateOrderNumber(),
                'customer_id' => $request->validated('customer_id'),
                'created_by_id' => $request->user()?->id,
                'branch_id' => $branchId,
                'fulfillment_type' => $fulfillmentType,
                'status' => $status,
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'total_amount' => $subtotal + $deliveryFee,
                'order_notes' => $request->validated('order_notes'),
            ]);

            foreach ($validatedItems as $item) {
                $order->items()->create([
                    'product_id' => $item['product']->id,
                    'quantity_or_weight' => (string) $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total_price' => $item['total_price'],
                ]);
            }

            app(StockService::class)->decrementForOrder(
                collect($validatedItems)->map(fn (array $item): array => [
                    'product' => $item['product'],
                    'quantity' => $item['quantity'],
                ])->all(),
            );

            return $order;
        });

        app(ActivityLogger::class)->log(
            action: 'order.created',
            description: "Order created: {$order->order_number}",
            subject: $order,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Order {$order->order_number} created successfully.",
        ]);

        return redirect()->route('admin.orders.index');
    }

    public function update(UpdateOrderRequest $request, Order $order, OrderFilterService $orderFilters): RedirectResponse
    {
        $branchId = $request->validated('branch_id');
        $status = OrderStatus::from($request->validated('status'));

        $order->update([
            'status' => $status,
            'branch_id' => $branchId ?: ($status === OrderStatus::Assigned ? $order->branch_id : null),
        ]);

        app(ActivityLogger::class)->log(
            action: 'order.updated',
            description: "Order updated: {$order->order_number}",
            subject: $order,
            properties: [
                'status' => $status->value,
                'branch_id' => $order->branch_id,
            ],
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "تم تحديث الطلب {$order->order_number} بنجاح.",
        ]);

        $redirectFilters = array_filter(
            $orderFilters->fromRequest($request),
            fn ($value): bool => $value !== null && $value !== '',
        );
        $redirectFilters['status'] = $status->value;

        if ($branchId !== null) {
            $redirectFilters['branch_id'] = $branchId;
        }

        return redirect()->route('admin.orders.show', [
            'order' => $order,
            ...$redirectFilters,
        ]);
    }

    public function destroy(Request $request, Order $order, OrderFilterService $orderFilters): RedirectResponse
    {
        $orderNumber = $order->order_number;
        $status = $order->status->value;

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

        app(ActivityLogger::class)->log(
            action: 'order.deleted',
            description: "Order deleted: {$orderNumber}",
            properties: [
                'order_number' => $orderNumber,
                'status' => $status,
            ],
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "تم حذف الطلب {$orderNumber} بنجاح.",
        ]);

        $redirectFilters = array_filter(
            $orderFilters->fromRequest($request),
            fn ($value): bool => $value !== null && $value !== '',
        );

        return redirect()->route('admin.orders.index', $redirectFilters);
    }
}
