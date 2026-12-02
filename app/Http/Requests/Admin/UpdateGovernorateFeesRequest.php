<?php

namespace App\Http\Requests\Admin;

use App\Models\Area;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Governorate;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class UpdateGovernorateFeesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('orders.update') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'governorates' => ['required', 'array', 'min:1'],
            'governorates.*.id' => ['nullable', 'integer', 'distinct', 'exists:governorates,id'],
            'governorates.*.name' => ['nullable', 'required_without:governorates.*.id', 'string', 'max:255'],
            'governorates.*.is_active' => ['required', 'boolean'],
            'governorates.*.areas' => ['sometimes', 'array'],
            'governorates.*.areas.*.id' => ['nullable', 'integer', 'exists:areas,id'],
            'governorates.*.areas.*.name' => ['required', 'string', 'max:255'],
            'governorates.*.areas.*.delivery_fee' => ['required', 'numeric', 'min:0', 'max:9999.99'],
            'governorates.*.areas.*.is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'governorates.*.name' => 'اسم المحافظة',
            'governorates.*.areas.*.name' => 'اسم المنطقة',
            'governorates.*.areas.*.delivery_fee' => 'سعر توصيل المنطقة',
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $this->validateUniqueNames($validator);
                $this->validateSafeDeletions($validator);
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        $governorates = $this->input('governorates');

        if (! is_array($governorates)) {
            return;
        }

        $this->merge([
            'governorates' => array_map(function (mixed $row): mixed {
                if (! is_array($row)) {
                    return $row;
                }

                $row['is_active'] = filter_var($row['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN);

                if (isset($row['name'])) {
                    $row['name'] = trim((string) $row['name']);
                }

                if (isset($row['areas']) && is_array($row['areas'])) {
                    $row['areas'] = array_map(function (mixed $area): mixed {
                        if (! is_array($area)) {
                            return $area;
                        }

                        $area['is_active'] = filter_var($area['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN);

                        if (isset($area['name'])) {
                            $area['name'] = trim((string) $area['name']);
                        }

                        return $area;
                    }, $row['areas']);
                }

                return $row;
            }, $governorates),
        ]);
    }

    private function validateUniqueNames(Validator $validator): void
    {
        $existingNames = Governorate::query()->pluck('name', 'id');
        $seenGovernorates = [];

        foreach ($this->input('governorates', []) as $index => $row) {
            $name = $row['name'] ?? $existingNames[$row['id'] ?? null] ?? null;

            if ($name === null || $name === '') {
                continue;
            }

            $key = $this->normalizeName($name);

            if (isset($seenGovernorates[$key])) {
                $validator->errors()->add("governorates.{$index}.name", "المحافظة «{$name}» مكررة.");
            }

            $seenGovernorates[$key] = true;

            $seenAreas = [];

            foreach ($row['areas'] ?? [] as $areaIndex => $area) {
                $areaKey = $this->normalizeName($area['name']);

                if (isset($seenAreas[$areaKey])) {
                    $validator->errors()->add(
                        "governorates.{$index}.areas.{$areaIndex}.name",
                        "المنطقة «{$area['name']}» مكررة داخل {$name}.",
                    );
                }

                $seenAreas[$areaKey] = true;
            }
        }
    }

    /**
     * Mirrors the database collation, which treats alef variants and diacritics as the same letters.
     */
    private function normalizeName(string $name): string
    {
        $withoutDiacritics = preg_replace('/[\x{064B}-\x{065F}\x{0640}]/u', '', $name) ?? $name;

        return mb_strtolower(str_replace(['أ', 'إ', 'آ'], 'ا', trim($withoutDiacritics)));
    }

    private function validateSafeDeletions(Validator $validator): void
    {
        $rows = collect($this->input('governorates', []));
        $keptGovernorateIds = $rows->pluck('id')->filter()->map(fn (mixed $id): int => (int) $id);

        $removedGovernorates = Governorate::query()
            ->whereNotIn('id', $keptGovernorateIds)
            ->get(['id', 'name']);

        foreach ($removedGovernorates as $governorate) {
            $isInUse = Customer::query()->where('governorate_id', $governorate->id)->exists()
                || Branch::query()->where('governorate_id', $governorate->id)->exists();

            if ($isInUse) {
                $validator->errors()->add(
                    'governorates',
                    "لا يمكن حذف «{$governorate->name}» لأنها مرتبطة بعملاء أو فروع. عطّلها بدلاً من الحذف.",
                );
            }
        }

        foreach ($rows as $index => $row) {
            if (! isset($row['areas']) || empty($row['id'])) {
                continue;
            }

            $keptAreaIds = collect($row['areas'])->pluck('id')->filter()->map(fn (mixed $id): int => (int) $id);

            $foreignAreaCount = Area::query()
                ->whereIn('id', $keptAreaIds)
                ->where('governorate_id', '!=', $row['id'])
                ->count();

            if ($foreignAreaCount > 0) {
                $validator->errors()->add("governorates.{$index}.areas", 'منطقة غير تابعة لهذه المحافظة.');
            }

            $removedAreas = Area::query()
                ->where('governorate_id', $row['id'])
                ->whereNotIn('id', $keptAreaIds)
                ->get(['id', 'name']);

            foreach ($removedAreas as $area) {
                if (Customer::query()->where('area_id', $area->id)->exists()) {
                    $validator->errors()->add(
                        "governorates.{$index}.areas",
                        "لا يمكن حذف المنطقة «{$area->name}» لأنها مرتبطة بعملاء. عطّلها بدلاً من الحذف.",
                    );
                }
            }
        }
    }
}
