<?php

namespace App\Http\Controllers;

use App\Enums\FulfillmentType;
use App\Enums\OrderStatus;
use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Governorate;
use App\Models\Order;
use App\Models\Product;
use App\Services\ShopSettingService;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CallCenterController extends Controller
{
    public function index(ShopSettingService $shopSettings): Response
    {
        return Inertia::render('CallCenter/Index', [
            'products' => Product::query()
                ->where('is_available', true)
                ->with('category:id,name')
                ->orderBy('name')
                ->get(['id', 'name', 'price', 'unit_type', 'image', 'category_id'])
                ->each(function (Product $product): void {
                    $product->setAttribute('image', $product->displayImageUrl());
                }),
            'branches' => Branch::query()
                ->where('is_active', true)
                ->orderBy('name', 'asc')
                ->get(['id', 'name', 'phone', 'address']),
            'default_delivery_fee' => $shopSettings->deliveryFee(),
            'governorates' => Governorate::toOptions(),
        ]);
    }

    public function searchCustomer(Request $request): JsonResponse
    {
        $phone = $request->string('phone')->trim()->toString();

        if ($phone === '') {
            return response()->json(['customer' => null]);
        }

        $customer = Customer::findByAnyPhone($phone)?->loadMissing(['governorate', 'area']);

        return response()->json([
            'customer' => $customer,
        ]);
    }

    public function storeCustomer(StoreCustomerRequest $request): JsonResponse
    {
        $customer = Customer::updateOrCreateByPhone(
            $request->validated('phone'),
            $request->safe()->except('phone'),
        );

        return response()->json([
            'customer' => $customer->fresh(['governorate', 'area']),
            'message' => 'Customer saved successfully.',
        ]);
    }

    public function storeOrder(StoreOrderRequest $request, ShopSettingService $shopSettings): RedirectResponse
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

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Order {$order->order_number} created successfully.",
        ]);

        return redirect()->route('call-center.index');
    }
}
