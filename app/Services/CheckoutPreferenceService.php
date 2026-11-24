<?php

namespace App\Services;

use App\Enums\FulfillmentType;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Request;

class CheckoutPreferenceService
{
    private const FULFILLMENT_KEY = 'checkout_fulfillment_type';

    private const BRANCH_KEY = 'checkout_branch_id';

    public function __construct(private Session $session) {}

    /**
     * @return array{fulfillment_type: string, branch_id: int|null}
     */
    public function get(): array
    {
        $fulfillmentType = $this->session->get(self::FULFILLMENT_KEY, FulfillmentType::Delivery->value);

        if (! in_array($fulfillmentType, FulfillmentType::values(), true)) {
            $fulfillmentType = FulfillmentType::Delivery->value;
        }

        $branchId = $this->session->get(self::BRANCH_KEY);

        return [
            'fulfillment_type' => $fulfillmentType,
            'branch_id' => is_numeric($branchId) ? (int) $branchId : null,
        ];
    }

    public function persistFromRequest(Request $request): void
    {
        if ($request->has('fulfillment_type')) {
            $fulfillmentType = $request->input('fulfillment_type');

            if (in_array($fulfillmentType, FulfillmentType::values(), true)) {
                $this->session->put(self::FULFILLMENT_KEY, $fulfillmentType);

                if ($fulfillmentType === FulfillmentType::Delivery->value) {
                    $this->session->forget(self::BRANCH_KEY);
                }
            }
        }

        if ($request->has('branch_id')) {
            $branchId = $request->input('branch_id');

            if ($branchId === null || $branchId === '') {
                $this->session->forget(self::BRANCH_KEY);
            } elseif (is_numeric($branchId)) {
                $this->session->put(self::BRANCH_KEY, (int) $branchId);
            }
        }
    }

    public function clear(): void
    {
        $this->session->forget([self::FULFILLMENT_KEY, self::BRANCH_KEY]);
    }
}
