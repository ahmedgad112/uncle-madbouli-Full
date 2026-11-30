<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ImportProductsRequest extends FormRequest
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
            'file' => ['required', 'file', 'extensions:xlsx,csv', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'اختار ملف الإكسل الأول.',
            'file.file' => 'اختار ملف إكسل صالح.',
            'file.extensions' => 'ارفع شيت إكسل بصيغة xlsx أو csv.',
            'file.max' => 'حجم الشيت لازم يكون أقل من 5 ميجا.',
        ];
    }
}
