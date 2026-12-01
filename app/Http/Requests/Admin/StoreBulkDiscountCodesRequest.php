<?php

namespace App\Http\Requests\Admin;

use App\Models\DiscountCode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreBulkDiscountCodesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'mode' => ['required', 'in:manual,generate'],
            'codes' => ['required_if:mode,manual', 'nullable', 'array', 'min:1', 'max:50'],
            'codes.*' => ['required', 'string', 'max:50', 'distinct', Rule::unique('discount_codes', 'code')],
            'quantity' => ['required_if:mode,generate', 'nullable', 'integer', 'min:1', 'max:50'],
            'prefix' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9_-]*$/'],
            'discount_percentage' => ['required', 'numeric', 'min:0.01', 'max:100'],
            'is_active' => ['required', 'boolean'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'mode.required' => 'اختر طريقة إنشاء الأكواد.',
            'mode.in' => 'طريقة الإنشاء غير صالحة.',
            'codes.required_if' => 'أدخل كودًا واحدًا على الأقل.',
            'codes.min' => 'أدخل كودًا واحدًا على الأقل.',
            'codes.max' => 'يمكنك إنشاء 50 كودًا كحد أقصى في المرة الواحدة.',
            'codes.*.distinct' => 'يوجد تكرار في الأكواد المدخلة.',
            'codes.*.unique' => 'أحد الأكواد مستخدم بالفعل.',
            'quantity.required_if' => 'حدد عدد الأكواد المطلوب توليدها.',
            'quantity.min' => 'يجب توليد كود واحد على الأقل.',
            'quantity.max' => 'يمكنك توليد 50 كودًا كحد أقصى في المرة الواحدة.',
            'prefix.regex' => 'البادئة يجب أن تحتوي على حروف أو أرقام أو - أو _ فقط.',
            'expires_at.after' => 'تاريخ الانتهاء يجب أن يكون في المستقبل.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $codes = $this->input('codes');

        if (is_string($codes)) {
            $codes = preg_split('/\r\n|\r|\n/', $codes) ?: [];
        }

        if (is_array($codes)) {
            $codes = collect($codes)
                ->map(fn (mixed $code): string => DiscountCode::normalizeCode((string) $code))
                ->filter(fn (string $code): bool => $code !== '')
                ->values()
                ->all();
        }

        $prefix = $this->input('prefix');

        $this->merge([
            'codes' => is_array($codes) ? $codes : null,
            'prefix' => is_string($prefix) ? DiscountCode::normalizeCode($prefix) : null,
            'is_active' => $this->boolean('is_active'),
            'max_uses' => $this->filled('max_uses') ? (int) $this->input('max_uses') : null,
            'quantity' => $this->filled('quantity') ? (int) $this->input('quantity') : null,
        ]);
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->input('mode') !== 'manual' || $validator->errors()->isNotEmpty()) {
                    return;
                }

                /** @var list<string>|null $codes */
                $codes = $this->input('codes');

                if (! is_array($codes) || $codes === []) {
                    $validator->errors()->add('codes', 'أدخل كودًا واحدًا على الأقل.');
                }
            },
        ];
    }
}
