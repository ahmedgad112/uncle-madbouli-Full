<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateGovernorateFeesRequest;
use App\Models\Area;
use App\Models\Governorate;
use App\Services\ActivityLogger;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class GovernorateController extends Controller
{
    public function update(UpdateGovernorateFeesRequest $request): RedirectResponse
    {
        /** @var list<array<string, mixed>> $rows */
        $rows = array_values($request->validated('governorates'));

        try {
            DB::transaction(function () use ($rows): void {
                $keptGovernorateIds = collect($rows)->pluck('id')->filter()->map(fn (mixed $id): int => (int) $id)->all();

                Governorate::query()->whereNotIn('id', $keptGovernorateIds)->delete();

                foreach ($rows as $position => $row) {
                    $attributes = [
                        'delivery_fee' => round((float) $row['delivery_fee'], 2),
                        'is_active' => (bool) $row['is_active'],
                        'sort_order' => $position,
                    ];

                    if (isset($row['name'])) {
                        $attributes['name'] = $row['name'];
                    }

                    $governorate = filled($row['id'] ?? null)
                        ? tap(Governorate::query()->findOrFail($row['id']))->update($attributes)
                        : Governorate::query()->create($attributes);

                    if (isset($row['areas'])) {
                        $this->syncAreas($governorate, array_values($row['areas']));
                    }
                }
            });
        } catch (UniqueConstraintViolationException) {
            return back()->withErrors([
                'governorates' => 'يوجد اسم محافظة أو منطقة مكرر. تأكد من عدم تكرار الأسماء ثم حاول مرة أخرى.',
            ]);
        }

        app(ActivityLogger::class)->log(
            action: 'governorates.updated',
            description: 'Governorates and areas updated',
            properties: ['count' => count($rows)],
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'تم حفظ المحافظات والمناطق وأسعار التوصيل.',
        ]);

        return redirect()->route('admin.delivery-fee.edit');
    }

    /**
     * @param  list<array<string, mixed>>  $areaRows
     */
    private function syncAreas(Governorate $governorate, array $areaRows): void
    {
        $keptAreaIds = collect($areaRows)->pluck('id')->filter()->map(fn (mixed $id): int => (int) $id)->all();

        $governorate->areas()->whereNotIn('id', $keptAreaIds)->delete();

        foreach ($areaRows as $position => $areaRow) {
            $attributes = [
                'name' => $areaRow['name'],
                'is_active' => (bool) $areaRow['is_active'],
                'sort_order' => $position,
            ];

            if (filled($areaRow['id'] ?? null)) {
                Area::query()->findOrFail($areaRow['id'])->update($attributes);
            } else {
                $governorate->areas()->create($attributes);
            }
        }
    }
}
