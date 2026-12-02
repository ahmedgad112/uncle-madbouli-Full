<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\ShopSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ShopSettingService
{
    public function getSettings(): ShopSetting
    {
        return ShopSetting::current();
    }

    public function deliveryFee(): float
    {
        return (float) ShopSetting::current()->delivery_fee;
    }

    public function isOrderingAvailable(): bool
    {
        return ! ShopSetting::current()->serviceIsClosed();
    }

    public function orderingUnavailableMessage(): string
    {
        return ShopSetting::current()->orderingUnavailableMessage();
    }

    /**
     * @return list<array{key: string, label: string, account_number: string|null, is_enabled: bool}>
     */
    public function enabledPaymentMethods(): array
    {
        return ShopSetting::current()->enabledPaymentMethods();
    }

    public function deliveryFeeFor(?Customer $customer): float
    {
        $customer?->loadMissing(['governorate', 'area']);

        $governorate = $customer?->governorate;
        $area = $customer?->area;

        if ($governorate?->is_active === true && $area?->is_active === true && $area->governorate_id === $governorate->id) {
            return (float) $area->delivery_fee;
        }

        if ($governorate?->is_active === true && ! $governorate->areas()->active()->exists()) {
            return (float) $governorate->delivery_fee;
        }

        if ($governorate?->is_active === true) {
            return 0.0;
        }

        return $this->deliveryFee();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateSettings(array $data): ShopSetting
    {
        $settings = ShopSetting::query()->firstOrCreate([], [
            'delivery_fee' => 0,
        ]);

        if (($data['remove_hero_image'] ?? false) === true || ($data['remove_hero_image'] ?? null) === '1') {
            $this->deleteHeroImage($settings);
            $data['hero_image'] = null;
        }

        unset($data['remove_hero_image']);

        if (($data['hero_image'] ?? null) instanceof UploadedFile) {
            $this->deleteHeroImage($settings);
            $data['hero_image'] = $data['hero_image']->store('shop', 'public');
        } else {
            unset($data['hero_image']);
        }

        if (array_key_exists('hero_stats', $data) && is_array($data['hero_stats'])) {
            $data['hero_stats'] = ShopSetting::heroStatsWithLiveBranchCount($data['hero_stats']);
        }

        if (array_key_exists('opens_at', $data) && array_key_exists('closes_at', $data) && ! array_key_exists('opening_hours', $data)) {
            $data['opening_hours'] = ShopSetting::workingHoursLabel($data['opens_at'], $data['closes_at']);
        }

        if (array_key_exists('payment_methods', $data) && is_array($data['payment_methods'])) {
            $data['payment_methods'] = ShopSetting::normalizePaymentMethods($data['payment_methods']);
        }

        if ($data !== []) {
            $settings->update($data);
        }

        return ShopSetting::current();
    }

    public function updateDeliveryFee(float $deliveryFee): ShopSetting
    {
        return $this->updateSettings([
            'delivery_fee' => round($deliveryFee, 2),
        ]);
    }

    private function deleteHeroImage(ShopSetting $settings): void
    {
        if (filled($settings->hero_image)) {
            Storage::disk('public')->delete($settings->hero_image);
        }
    }
}
