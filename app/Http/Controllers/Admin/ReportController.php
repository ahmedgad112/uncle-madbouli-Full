<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\UnitType;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\OrderFilterService;
use App\Services\ReportExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, OrderFilterService $orderFilters): Response
    {
        $filters = $orderFilters->fromRequest($request);
        $ordersQuery = $orderFilters->apply(Order::query(), $filters);

        $ordersCount = (clone $ordersQuery)->count();
        $cancelledCount = (clone $ordersQuery)->where('status', OrderStatus::Cancelled)->count();

        $deliveredStats = (clone $ordersQuery)
            ->where('status', OrderStatus::Delivered)
            ->toBase()
            ->selectRaw('COUNT(*) as delivered_count')
            ->selectRaw('COALESCE(SUM(orders.total_amount), 0) as sales_total')
            ->selectRaw('COALESCE(SUM(orders.subtotal), 0) as gross_sales')
            ->selectRaw('COALESCE(SUM(orders.discount_amount), 0) as discount_total')
            ->selectRaw('COALESCE(SUM(CASE WHEN orders.discount_amount > 0 THEN 1 ELSE 0 END), 0) as discounted_invoices_count')
            ->first();

        $deliveredCount = (int) ($deliveredStats?->delivered_count ?? 0);
        $salesTotal = (float) ($deliveredStats?->sales_total ?? 0);
        $grossSales = (float) ($deliveredStats?->gross_sales ?? 0);
        $discountTotal = (float) ($deliveredStats?->discount_total ?? 0);
        $discountedInvoicesCount = (int) ($deliveredStats?->discounted_invoices_count ?? 0);
        $netAfterDiscount = round($grossSales - $discountTotal, 2);

        $byDiscountCode = (clone $ordersQuery)
            ->where('status', OrderStatus::Delivered)
            ->where('orders.discount_amount', '>', 0)
            ->select('orders.discount_code')
            ->selectRaw('COUNT(*) as invoices_count')
            ->selectRaw('SUM(orders.subtotal) as amount_before_discount')
            ->selectRaw('SUM(orders.discount_amount) as discount_total')
            ->selectRaw('SUM(orders.subtotal - orders.discount_amount) as amount_after_discount')
            ->groupBy('orders.discount_code')
            ->orderByDesc('discount_total')
            ->get()
            ->map(fn ($row): array => [
                'code' => $row->discount_code ?: 'بدون كود',
                'invoices_count' => (int) $row->invoices_count,
                'amount_before_discount' => (float) $row->amount_before_discount,
                'discount_total' => (float) $row->discount_total,
                'amount_after_discount' => (float) $row->amount_after_discount,
            ])
            ->values()
            ->all();

        $byStatus = (clone $ordersQuery)
            ->select('orders.status')
            ->selectRaw('COUNT(*) as orders_count')
            ->selectRaw('SUM(orders.total_amount) as total_amount')
            ->groupBy('orders.status')
            ->get()
            ->map(fn ($row): array => [
                'status' => $row->status instanceof OrderStatus ? $row->status->value : (string) $row->status,
                'status_label' => $row->status instanceof OrderStatus ? $row->status->label() : (string) $row->status,
                'orders_count' => (int) $row->orders_count,
                'total_amount' => (float) $row->total_amount,
            ])
            ->values()
            ->all();

        $byBranch = (clone $ordersQuery)
            ->leftJoin('branches', 'branches.id', '=', 'orders.branch_id')
            ->select('branches.id', 'branches.name')
            ->selectRaw('COUNT(orders.id) as orders_count')
            ->selectRaw('SUM(CASE WHEN orders.status = ? THEN orders.total_amount ELSE 0 END) as sales_total', [OrderStatus::Delivered->value])
            ->groupBy('branches.id', 'branches.name')
            ->orderByDesc('sales_total')
            ->get()
            ->map(fn ($row): array => [
                'id' => $row->id,
                'name' => $row->name ?? 'بدون فرع',
                'orders_count' => (int) $row->orders_count,
                'sales_total' => (float) $row->sales_total,
            ])
            ->values()
            ->all();

        $orderIdsSubquery = (clone $ordersQuery)->select('orders.id');

        $byCategory = OrderItem::query()
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->whereIn('order_items.order_id', $orderIdsSubquery)
            ->select('categories.id', 'categories.name')
            ->selectRaw('SUM(order_items.total_price) as sales_total')
            ->selectRaw('COUNT(DISTINCT order_items.order_id) as orders_count')
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('sales_total')
            ->get()
            ->map(fn ($row): array => [
                'id' => $row->id,
                'name' => $row->name ?? 'بدون قسم',
                'orders_count' => (int) $row->orders_count,
                'sales_total' => (float) $row->sales_total,
            ])
            ->values()
            ->all();

        $topProducts = OrderItem::query()
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->whereIn('order_items.order_id', $orderIdsSubquery)
            ->select('products.id', 'products.name', 'products.unit_type')
            ->selectRaw('SUM(order_items.quantity_or_weight) as quantity_total')
            ->selectRaw('SUM(order_items.total_price) as sales_total')
            ->selectRaw('COUNT(DISTINCT order_items.order_id) as orders_count')
            ->groupBy('products.id', 'products.name', 'products.unit_type')
            ->orderByDesc('sales_total')
            ->limit(10)
            ->get()
            ->map(fn ($row): array => [
                'id' => $row->id,
                'name' => $row->name,
                'unit_type' => $row->unit_type instanceof UnitType ? $row->unit_type->value : (string) $row->unit_type,
                'quantity_total' => (float) $row->quantity_total,
                'sales_total' => (float) $row->sales_total,
                'orders_count' => (int) $row->orders_count,
            ])
            ->values()
            ->all();

        $dailySales = (clone $ordersQuery)
            ->selectRaw('DATE(orders.created_at) as date')
            ->selectRaw('COUNT(*) as orders_count')
            ->selectRaw('SUM(CASE WHEN orders.status = ? THEN orders.total_amount ELSE 0 END) as sales_total', [OrderStatus::Delivered->value])
            ->groupBy(DB::raw('DATE(orders.created_at)'))
            ->orderByDesc('date')
            ->limit(14)
            ->get()
            ->map(fn ($row): array => [
                'date' => (string) $row->date,
                'orders_count' => (int) $row->orders_count,
                'sales_total' => (float) $row->sales_total,
            ])
            ->values()
            ->all();

        return Inertia::render('Admin/Reports/Index', [
            'summary' => [
                'orders_count' => $ordersCount,
                'sales_total' => $salesTotal,
                'delivered_count' => $deliveredCount,
                'cancelled_count' => $cancelledCount,
                'average_order_value' => $deliveredCount > 0 ? round($salesTotal / $deliveredCount, 2) : 0,
                'gross_sales' => $grossSales,
                'discount_total' => $discountTotal,
                'net_after_discount' => $netAfterDiscount,
                'discounted_invoices_count' => $discountedInvoicesCount,
            ],
            'byDiscountCode' => $byDiscountCode,
            'byStatus' => $byStatus,
            'byBranch' => $byBranch,
            'byCategory' => $byCategory,
            'topProducts' => $topProducts,
            'dailySales' => $dailySales,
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

    public function exportExcel(Request $request, ReportExportService $reportExport): StreamedResponse
    {
        return $reportExport->download($request);
    }
}
