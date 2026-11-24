<?php

use App\Enums\OrderStatus;
use App\Models\DiscountCode;
use App\Models\Order;
use App\Models\User;

test('admin can access reports page', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.reports.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page->component('Admin/Reports/Index'));
});

test('reports include discount invoices and prices before and after discount', function () {
    $admin = User::factory()->admin()->create();
    $code = DiscountCode::factory()->create([
        'code' => 'SAVE10',
        'discount_percentage' => 10,
    ]);

    Order::factory()->delivered()->create([
        'subtotal' => 400,
        'discount_code_id' => $code->id,
        'discount_code' => 'SAVE10',
        'discount_amount' => 40,
        'delivery_fee' => 20,
        'total_amount' => 380,
        'created_at' => now(),
    ]);

    Order::factory()->delivered()->create([
        'subtotal' => 200,
        'discount_amount' => 0,
        'delivery_fee' => 0,
        'total_amount' => 200,
        'created_at' => now(),
    ]);

    Order::factory()->pending()->create([
        'subtotal' => 100,
        'discount_code_id' => $code->id,
        'discount_code' => 'SAVE10',
        'discount_amount' => 10,
        'delivery_fee' => 0,
        'total_amount' => 90,
        'created_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.reports.index', ['date_preset' => 'today']))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Reports/Index')
            ->where('summary.orders_count', 3)
            ->where('summary.delivered_count', 2)
            ->where('summary.sales_total', 580)
            ->where('summary.gross_sales', 600)
            ->where('summary.discount_total', 40)
            ->where('summary.net_after_discount', 560)
            ->where('summary.discounted_invoices_count', 1)
            ->has('byDiscountCode', 1)
            ->where('byDiscountCode.0.code', 'SAVE10')
            ->where('byDiscountCode.0.invoices_count', 1)
            ->where('byDiscountCode.0.amount_before_discount', 400)
            ->where('byDiscountCode.0.discount_total', 40)
            ->where('byDiscountCode.0.amount_after_discount', 360));
});

test('admin can export daily report as excel', function () {
    $admin = User::factory()->admin()->create();
    $date = today()->toDateString();
    $code = DiscountCode::factory()->create([
        'code' => 'SAVE10',
        'discount_percentage' => 10,
    ]);

    $order = Order::factory()->create([
        'status' => OrderStatus::Delivered,
        'subtotal' => 250,
        'discount_code_id' => $code->id,
        'discount_code' => 'SAVE10',
        'discount_amount' => 25,
        'delivery_fee' => 0,
        'total_amount' => 225,
        'order_notes' => 'طلب تجريبي',
        'created_at' => now(),
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.reports.export', ['date' => $date]));

    $response
        ->assertSuccessful()
        ->assertDownload("sales-report-{$date}.xls");

    $content = $response->streamedContent();

    expect($content)
        ->toContain('Worksheet')
        ->toContain($order->order_number)
        ->toContain('طلب تجريبي')
        ->toContain('ملخص يومي')
        ->toContain('SAVE10')
        ->toContain('السعر قبل الخصم')
        ->toContain('السعر بعد الخصم')
        ->toContain('أكواد الخصم');
});

test('cashier cannot export reports', function () {
    $cashier = User::factory()->cashier()->create();

    $this->actingAs($cashier)
        ->get(route('admin.reports.export', ['date' => today()->toDateString()]))
        ->assertForbidden();
});
