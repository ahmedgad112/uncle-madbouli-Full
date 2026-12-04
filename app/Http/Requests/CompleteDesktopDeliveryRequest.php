<?php

namespace App\Http\Requests;

use App\Models\DesktopDeliveryOrder;
use Illuminate\Foundation\Http\FormRequest;

class CompleteDesktopDeliveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $order = $this->route('desktopOrder');
        $user = $this->user();

        return $order instanceof DesktopDeliveryOrder
            && $user !== null
            && $order->delivery_user_id === $user->id;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
