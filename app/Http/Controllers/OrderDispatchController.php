<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Http\Requests\AssignBranchRequest;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class OrderDispatchController extends Controller
{
    public function assignBranch(AssignBranchRequest $request, Order $order): RedirectResponse
    {
        if ($order->status === OrderStatus::Delivered || $order->status === OrderStatus::Cancelled) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Cannot reassign a completed or cancelled order.',
            ]);

            return back();
        }

        $order->update([
            'branch_id' => $request->validated('branch_id'),
            'status' => OrderStatus::Assigned,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Order {$order->order_number} assigned to branch.",
        ]);

        return back();
    }
}
