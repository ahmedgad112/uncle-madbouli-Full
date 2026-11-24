<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Order;
use App\Models\Product;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $totalSales = (float) Order::query()
            ->where('status', OrderStatus::Delivered)
            ->sum('total_amount');

        $totalOrders = Order::query()->count();

        $branchPerformance = Branch::query()
            ->withCount([
                'orders as total_orders',
                'orders as delivered_orders' => fn ($query) => $query->where('status', OrderStatus::Delivered),
            ])
            ->withSum([
                'orders as total_sales' => fn ($query) => $query->where('status', OrderStatus::Delivered),
            ], 'total_amount')
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (Branch $branch): array => [
                'id' => $branch->id,
                'name' => $branch->name,
                'total_orders' => $branch->total_orders,
                'delivered_orders' => $branch->delivered_orders,
                'total_sales' => (float) ($branch->total_sales ?? 0),
            ]);

        $recentOrders = Order::query()
            ->with(['customer:id,name,phone', 'branch:id,name'])
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn (Order $order): array => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $order->status->value,
                'status_label' => $order->status->label(),
                'fulfillment_type' => $order->fulfillment_type->value,
                'fulfillment_type_label' => $order->fulfillment_type->label(),
                'total_amount' => $order->total_amount,
                'customer_name' => $order->customer?->name,
                'branch_name' => $order->branch?->name,
                'created_at' => $order->created_at?->toIso8601String(),
            ]);

        $pendingCount = Order::query()->where('status', OrderStatus::Pending)->count();
        $deliveredCount = Order::query()->where('status', OrderStatus::Delivered)->count();
        $todayOrders = Order::query()->whereDate('created_at', today())->count();
        $activeProducts = Product::query()->where('is_available', true)->where('stock_quantity', '>', 0)->count();
        $lowStockProducts = Product::query()
            ->where('is_available', true)
            ->where('stock_quantity', '>', 0)
            ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
            ->count();

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'total_sales' => $totalSales,
                'total_orders' => $totalOrders,
                'pending_orders' => $pendingCount,
                'delivered_orders' => $deliveredCount,
                'today_orders' => $todayOrders,
                'active_products' => $activeProducts,
                'low_stock_products' => $lowStockProducts,
            ],
            'branchPerformance' => $branchPerformance,
            'recentOrders' => $recentOrders,
        ]);
    }
}
