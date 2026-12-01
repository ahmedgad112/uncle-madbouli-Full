<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBulkDiscountCodesRequest;
use App\Http\Requests\Admin\StoreDiscountCodeRequest;
use App\Http\Requests\Admin\UpdateDiscountCodeRequest;
use App\Models\DiscountCode;
use App\Services\ActivityLogger;
use App\Services\DiscountCodeGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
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
                ->orderByDesc('id')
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

    public function bulkStore(
        StoreBulkDiscountCodesRequest $request,
        DiscountCodeGenerator $generator,
        ActivityLogger $activityLogger,
    ): RedirectResponse {
        $validated = $request->validated();

        /** @var list<string> $codes */
        $codes = $validated['mode'] === 'generate'
            ? $generator->generateUnique(
                quantity: (int) $validated['quantity'],
                prefix: $validated['prefix'] ?? null,
            )
            : array_values($validated['codes']);

        $attributes = [
            'discount_percentage' => $validated['discount_percentage'],
            'is_active' => $validated['is_active'],
            'max_uses' => $validated['max_uses'] ?? null,
            'expires_at' => $validated['expires_at'] ?? null,
        ];

        DB::transaction(function () use ($codes, $attributes): void {
            foreach ($codes as $code) {
                DiscountCode::query()->create([
                    ...$attributes,
                    'code' => $code,
                ]);
            }
        });

        $activityLogger->log(
            action: 'discount_code.bulk_created',
            description: 'Bulk discount codes created: '.count($codes),
            properties: [
                'count' => count($codes),
                'codes' => $codes,
                'discount_percentage' => $attributes['discount_percentage'],
                'max_uses' => $attributes['max_uses'],
                'expires_at' => $attributes['expires_at'],
            ],
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'تم إنشاء '.count($codes).' كود خصم بنجاح.',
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
