<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateShopSettingRequest;
use App\Models\Governorate;
use App\Models\ShopSetting;
use App\Services\ActivityLogger;
use App\Services\ShopSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;

class ShopSettingController extends Controller
{
    public function __construct(private ShopSettingService $shopSettings) {}

    public function edit(): Response
    {
        return Inertia::render('Admin/DeliveryFee/Index', [
            'settings' => $this->shopSettings->getSettings()->applyLiveHeroStats(),
            'governorates' => Governorate::toOptions(activeOnly: false),
            'active_branch_count' => ShopSetting::activeBranchCount(),
        ]);
    }

    public function update(UpdateShopSettingRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        if (array_key_exists('delivery_fee', $validated)) {
            $validated['delivery_fee'] = round((float) $validated['delivery_fee'], 2);
        }

        $this->shopSettings->updateSettings($validated);

        $logged = collect($validated)
            ->reject(fn (mixed $value): bool => $value instanceof UploadedFile)
            ->all();

        app(ActivityLogger::class)->log(
            action: 'shop_settings.updated',
            description: 'Shop settings & storefront texts updated',
            properties: $logged,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'تم حفظ القسم بنجاح.',
        ]);

        return redirect()->route('admin.delivery-fee.edit');
    }
}
