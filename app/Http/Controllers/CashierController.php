<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Http\Requests\SelectCashierBranchRequest;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Models\Branch;
use App\Models\Order;
use App\Models\User;
use App\Services\CashierBranchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class CashierController extends Controller
{
    public function __construct(private CashierBranchService $cashierBranchService) {}

    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $canSelectBranch = $this->cashierBranchService->canSelectBranch($user);
        $branch = $this->cashierBranchService->resolveBranch($user);

        if ($branch === null && ! $canSelectBranch) {
            abort(403, 'Your account is not assigned to a branch.');
        }

        $orders = $branch === null
            ? collect()
            : $this->ordersForBranch($branch);

        return Inertia::render('Cashier/Index', [
            'orders' => $orders,
            'branch' => $branch?->only(['id', 'name', 'phone', 'address']),
            'canSelectBranch' => $canSelectBranch,
            'branches' => $canSelectBranch
                ? $this->cashierBranchService->selectableBranches()->map(fn (Branch $item): array => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'phone' => $item->phone,
                    'address' => $item->address,
                ])->values()
                : [],
            'exitUrl' => $canSelectBranch
                ? route($user->dashboardRoute())
                : null,
        ]);
    }

    public function selectBranch(SelectCashierBranchRequest $request): RedirectResponse
    {
        $this->cashierBranchService->select((int) $request->validated('branch_id'));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'تم تحديد الفرع لشاشة الكاشير.',
        ]);

        return redirect()->route('cashier.orders');
    }

    public function clearBranch(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($this->cashierBranchService->canSelectBranch($user), 403);

        $this->cashierBranchService->clear();

        return redirect()->route($user->dashboardRoute());
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): RedirectResponse
    {
        $order->update([
            'status' => OrderStatus::from($request->validated('status')),
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Order {$order->order_number} updated to {$order->status->label()}.",
        ]);

        return redirect()->route('cashier.orders');
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function ordersForBranch(Branch $branch): Collection
    {
        return Order::query()
            ->with(['customer:id,name,phone,address', 'items.product:id,name,unit_type'])
            ->where('branch_id', $branch->id)
            ->whereNotIn('status', [OrderStatus::Cancelled])
            ->where(function ($query): void {
                $query->whereIn('status', [
                    OrderStatus::Assigned,
                    OrderStatus::Preparing,
                    OrderStatus::OutForDelivery,
                ])->orWhere(function ($query): void {
                    $query->where('status', OrderStatus::Delivered)
                        ->whereDate('updated_at', today());
                });
            })
            ->latest()
            ->get()
            ->map(fn (Order $order): array => [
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
                'updated_at' => $order->updated_at?->toIso8601String(),
                'customer' => $order->customer,
                'items' => $order->items->map(fn ($item): array => [
                    'id' => $item->id,
                    'product_name' => $item->product?->name,
                    'unit_type' => $item->product?->unit_type?->value,
                    'quantity_or_weight' => $item->quantity_or_weight,
                    'unit_price' => $item->unit_price,
                    'total_price' => $item->total_price,
                ]),
                'next_statuses' => array_map(
                    fn (OrderStatus $status): array => [
                        'value' => $status->value,
                        'label' => $status->label(),
                    ],
                    $order->status->cashierTransitions(),
                ),
            ]);
    }
}
