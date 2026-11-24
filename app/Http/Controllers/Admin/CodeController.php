<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreDiscountCodeRequest;
use App\Http\Requests\Admin\UpdateDiscountCodeRequest;
use App\Models\DiscountCode;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CodeController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Codes/Index', [
            'codes' => DiscountCode::query()
                ->withCount('orders')
                ->orderByDesc('created_at')
                ->get()
                ->map(fn (DiscountCode $code): array => [
                    'id' => $code->id,
                    'code' => $code->code,
                    'discount_percentage' => $code->discount_percentage,
                    'is_active' => $code->is_active,
                    'max_uses' => $code->max_uses,
                    'times_used' => $code->times_used,
                    'expires_at' => $code->expires_at?->toIso8601String(),
                    'orders_count' => $code->orders_count,
                    'is_usable' => $code->isUsable(),
                ]),
        ]);
    }

    public function store(StoreDiscountCodeRequest $request): RedirectResponse
    {
        $code = DiscountCode::query()->create($request->validated());

        app(ActivityLogger::class)->log(
            action: 'discount_code.created',
            description: "Discount code created: {$code->code}",
            subject: $code,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'تم إنشاء الكود بنجاح.',
        ]);

        return redirect()->route('admin.codes.index');
    }

    public function update(UpdateDiscountCodeRequest $request, DiscountCode $discountCode): RedirectResponse
    {
        $discountCode->update($request->validated());

        app(ActivityLogger::class)->log(
            action: 'discount_code.updated',
            description: "Discount code updated: {$discountCode->code}",
            subject: $discountCode,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'تم تحديث الكود بنجاح.',
        ]);

        return redirect()->route('admin.codes.index');
    }

    public function destroy(DiscountCode $discountCode): RedirectResponse
    {
        $codeValue = $discountCode->code;

        $discountCode->delete();

        app(ActivityLogger::class)->log(
            action: 'discount_code.deleted',
            description: "Discount code deleted: {$codeValue}",
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'تم حذف الكود بنجاح.',
        ]);

        return redirect()->route('admin.codes.index');
    }
}
