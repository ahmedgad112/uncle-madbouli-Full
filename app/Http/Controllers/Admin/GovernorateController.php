<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateGovernorateFeesRequest;
use App\Models\Governorate;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class GovernorateController extends Controller
{
    public function update(UpdateGovernorateFeesRequest $request): RedirectResponse
    {
        $governorates = $request->validated('governorates');

        DB::transaction(function () use ($governorates): void {
            foreach ($governorates as $row) {
                Governorate::query()
                    ->whereKey($row['id'])
                    ->update([
                        'delivery_fee' => round((float) $row['delivery_fee'], 2),
                        'is_active' => (bool) $row['is_active'],
                    ]);
            }
        });

        app(ActivityLogger::class)->log(
            action: 'governorates.delivery_fees_updated',
            description: 'Governorate delivery fees updated',
            properties: ['count' => count($governorates)],
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'تم حفظ أسعار التوصيل حسب المحافظة.',
        ]);

        return redirect()->route('admin.delivery-fee.edit');
    }
}
