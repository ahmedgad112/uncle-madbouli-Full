<?php

namespace App\Http\Requests;

use App\Services\CashierBranchService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SelectCashierBranchRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && app(CashierBranchService::class)->canSelectBranch($user);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'branch_id' => [
                'required',
                'integer',
                Rule::exists('branches', 'id')->where('is_active', true),
            ],
        ];
    }
}
