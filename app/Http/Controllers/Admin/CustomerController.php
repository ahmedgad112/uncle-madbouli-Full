<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateCustomerRequest;
use App\Http\Requests\StoreCustomerRequest;
use App\Models\Customer;
use App\Models\Governorate;
use App\Models\Order;
use App\Models\ProductReview;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Customers/Index', [
            'customers' => Customer::query()
                ->with(['governorate:id,name', 'area:id,name'])
                ->withCount(['orders', 'productReviews'])
                ->orderByDesc('created_at')
                ->get()
                ->map(fn (Customer $customer): array => $this->formatCustomer($customer)),
            'governorates' => Governorate::toOptions(),
        ]);
    }

    public function show(Customer $customer): Response
    {
        $customer->load(['governorate:id,name', 'area:id,name']);
        $customer->loadCount(['orders', 'productReviews']);

        $orders = $customer->orders()
            ->with('branch:id,name')
            ->withCount('items')
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Order $order): array => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $order->status->value,
                'status_label' => $order->status->customerLabelFor($order->fulfillment_type),
                'fulfillment_type' => $order->fulfillment_type->value,
                'fulfillment_type_label' => $order->fulfillment_type->label(),
                'total_amount' => $order->total_amount,
                'created_at' => $order->created_at?->toIso8601String(),
                'branch' => $order->branch,
                'items_count' => $order->items_count,
            ]);

        $reviews = $customer->productReviews()
            ->with('product:id,name')
            ->latest()
            ->get()
            ->map(fn (ProductReview $review): array => [
                'id' => $review->id,
                'rating' => $review->rating,
                'comment' => $review->comment,
                'product_name' => $review->product?->name,
                'created_at' => $review->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        return Inertia::render('Admin/Customers/Show', [
            'customer' => $this->formatCustomer($customer),
            'orders' => $orders,
            'reviews' => $reviews,
        ]);
    }

    public function search(Request $request): JsonResponse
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

    public function store(StoreCustomerRequest $request): RedirectResponse|JsonResponse
    {
        $customer = Customer::updateOrCreateByPhone(
            $request->validated('phone'),
            $request->safe()->except('phone'),
        );

        app(ActivityLogger::class)->log(
            action: 'customer.created',
            description: "Customer saved: {$customer->name}",
            subject: $customer,
        );

        if ($request->expectsJson()) {
            return response()->json([
                'customer' => $customer->fresh(['governorate', 'area']),
                'message' => 'Customer saved successfully.',
            ]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Customer created successfully.',
        ]);

        return redirect()->route('admin.customers.index');
    }

    public function update(UpdateCustomerRequest $request, Customer $customer): RedirectResponse
    {
        $customer->update($request->validated());

        app(ActivityLogger::class)->log(
            action: 'customer.updated',
            description: "Customer updated: {$customer->name}",
            subject: $customer,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Customer updated successfully.',
        ]);

        return redirect()->route('admin.customers.index');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        if ($customer->orders()->exists()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Cannot delete a customer that has orders.',
            ]);

            return redirect()->route('admin.customers.index');
        }

        $name = $customer->name;
        $phone = $customer->phone;

        $customer->delete();

        app(ActivityLogger::class)->log(
            action: 'customer.deleted',
            description: "Customer deleted: {$name}",
            properties: ['phone' => $phone],
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Customer deleted successfully.',
        ]);

        return redirect()->route('admin.customers.index');
    }

    /**
     * @return array{
     *     id: int,
     *     name: string,
     *     phone: string|null,
     *     secondary_phone: string|null,
     *     address: string|null,
     *     governorate_id: int|null,
     *     governorate: string|null,
     *     area_id: int|null,
     *     area: string|null,
     *     notes: string|null,
     *     email: string|null,
     *     orders_count: int,
     *     reviews_count: int
     * }
     */
    private function formatCustomer(Customer $customer): array
    {
        return [
            'id' => $customer->id,
            'name' => $customer->name,
            'phone' => $customer->phone,
            'secondary_phone' => $customer->secondary_phone,
            'address' => $customer->address,
            'governorate_id' => $customer->governorate_id,
            'governorate' => $customer->governorate?->name,
            'area_id' => $customer->area_id,
            'area' => $customer->area?->name,
            'notes' => $customer->notes,
            'email' => $customer->email,
            'orders_count' => (int) ($customer->orders_count ?? 0),
            'reviews_count' => (int) ($customer->product_reviews_count ?? 0),
        ];
    }
}
