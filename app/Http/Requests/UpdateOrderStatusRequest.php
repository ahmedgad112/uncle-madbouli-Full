<?php

namespace App\Http\Requests;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\CashierBranchService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $order = $this->route('order');

        if (! $order instanceof Order) {
            return false;
        }

        $user = $this->user();

        if ($user === null) {
            return false;
        }

        $branchId = app(CashierBranchService::class)->resolveBranchId($user);

        return $branchId !== null
            && $branchId === $order->branch_id;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Order $order */
        $order = $this->route('order');

        $allowedStatuses = array_map(
            fn (OrderStatus $status): string => $status->value,
            $order->status->cashierTransitions(),
        );

        return [
            'status' => ['required', Rule::in($allowedStatuses)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.in' => 'This status transition is not allowed.',
        ];
    }
}
