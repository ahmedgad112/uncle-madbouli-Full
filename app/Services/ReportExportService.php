<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportService
{
    public function __construct(private OrderFilterService $orderFilters) {}

    public function download(Request $request): StreamedResponse
    {
        $filters = $this->orderFilters->fromRequest($request);
        $ordersQuery = $this->orderFilters->apply(
            Order::query()->with(['customer:id,name,phone', 'branch:id,name']),
            $filters,
        );

        /** @var Collection<int, Order> $orders */
        $orders = (clone $ordersQuery)
            ->orderBy('orders.created_at')
            ->get();

        $dailySales = (clone $ordersQuery)
            ->selectRaw('DATE(orders.created_at) as date')
            ->selectRaw('COUNT(*) as orders_count')
            ->selectRaw('SUM(CASE WHEN orders.status = ? THEN orders.subtotal ELSE 0 END) as gross_sales', [OrderStatus::Delivered->value])
            ->selectRaw('SUM(CASE WHEN orders.status = ? THEN orders.discount_amount ELSE 0 END) as discount_total', [OrderStatus::Delivered->value])
            ->selectRaw('SUM(CASE WHEN orders.status = ? THEN orders.total_amount ELSE 0 END) as sales_total', [OrderStatus::Delivered->value])
            ->selectRaw('SUM(CASE WHEN orders.status = ? THEN 1 ELSE 0 END) as cancelled_count', [OrderStatus::Cancelled->value])
            ->groupBy(DB::raw('DATE(orders.created_at)'))
            ->orderBy('date')
            ->get();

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
            ->get();

        $filename = $this->filename($filters);

        return response()->streamDownload(function () use ($orders, $dailySales, $byDiscountCode): void {
            echo $this->buildSpreadsheet($orders, $dailySales, $byDiscountCode);
        }, $filename, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
        ]);
    }

    /**
     * @param  array{
     *     status: string,
     *     branch_id: int|null,
     *     date_preset: string,
     *     date: string|null,
     *     category_id: int|null,
     *     unit_type: string,
     *     product_id: int|null
     * }  $filters
     */
    private function filename(array $filters): string
    {
        $datePart = $filters['date']
            ?? match ($filters['date_preset']) {
                'today' => today()->toDateString(),
                'yesterday' => today()->subDay()->toDateString(),
                default => now()->format('Y-m-d_His'),
            };

        return "sales-report-{$datePart}.xls";
    }

    /**
     * @param  Collection<int, Order>  $orders
     * @param  \Illuminate\Support\Collection<int, object>  $dailySales
     * @param  \Illuminate\Support\Collection<int, object>  $byDiscountCode
     */
    private function buildSpreadsheet(
        Collection $orders,
        \Illuminate\Support\Collection $dailySales,
        \Illuminate\Support\Collection $byDiscountCode,
    ): string {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<?mso-application progid="Excel.Sheet"?>'."\n";
        $xml .= '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">';

        $xml .= '<Worksheet ss:Name="'.$this->escape('الطلبات').'"><Table>';
        $xml .= $this->row([
            'رقم الطلب',
            'التاريخ',
            'الوقت',
            'اسم العميل',
            'هاتف العميل',
            'الفرع',
            'نوع الاستلام',
            'الحالة',
            'السعر قبل الخصم',
            'كود الخصم',
            'الخصم',
            'السعر بعد الخصم',
            'رسوم التوصيل',
            'الإجمالي',
            'ملاحظات',
        ]);

        foreach ($orders as $order) {
            $discountAmount = (float) ($order->discount_amount ?? 0);
            $amountAfterDiscount = round((float) $order->subtotal - $discountAmount, 2);

            $xml .= $this->row([
                $order->order_number,
                $order->created_at?->format('Y-m-d') ?? '',
                $order->created_at?->format('H:i') ?? '',
                $order->customer?->name ?? '',
                $order->customer?->phone ?? '',
                $order->branch?->name ?? 'بدون فرع',
                $order->fulfillment_type->label(),
                $order->status->label(),
                (string) $order->subtotal,
                (string) ($order->discount_code ?? ''),
                (string) ($order->discount_amount ?? '0.00'),
                (string) $amountAfterDiscount,
                (string) $order->delivery_fee,
                (string) $order->total_amount,
                (string) ($order->order_notes ?? ''),
            ]);
        }

        $xml .= '</Table></Worksheet>';

        $xml .= '<Worksheet ss:Name="'.$this->escape('ملخص يومي').'"><Table>';
        $xml .= $this->row([
            'التاريخ',
            'عدد الطلبات',
            'السعر قبل الخصم',
            'الخصومات',
            'صافي المبيعات المسلّمة',
            'الطلبات الملغاة',
        ]);

        foreach ($dailySales as $day) {
            $xml .= $this->row([
                (string) $day->date,
                (string) $day->orders_count,
                (string) $day->gross_sales,
                (string) $day->discount_total,
                (string) $day->sales_total,
                (string) $day->cancelled_count,
            ]);
        }

        $xml .= '</Table></Worksheet>';

        $xml .= '<Worksheet ss:Name="'.$this->escape('أكواد الخصم').'"><Table>';
        $xml .= $this->row([
            'كود الخصم',
            'عدد الفواتير',
            'السعر قبل الخصم',
            'قيمة الخصم',
            'السعر بعد الخصم',
        ]);

        foreach ($byDiscountCode as $row) {
            $xml .= $this->row([
                (string) ($row->discount_code ?: 'بدون كود'),
                (string) $row->invoices_count,
                (string) $row->amount_before_discount,
                (string) $row->discount_total,
                (string) $row->amount_after_discount,
            ]);
        }

        $xml .= '</Table></Worksheet>';
        $xml .= '</Workbook>';

        return $xml;
    }

    /**
     * @param  list<string>  $cells
     */
    private function row(array $cells): string
    {
        $xml = '<Row>';

        foreach ($cells as $cell) {
            $xml .= '<Cell><Data ss:Type="String">'.$this->escape($cell).'</Data></Cell>';
        }

        return $xml.'</Row>';
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
