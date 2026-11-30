<?php

namespace App\Rules;

use App\Models\Area;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class AreaBelongsToGovernorate implements DataAwareRule, ValidationRule
{
    /**
     * Indicates whether the rule should be implicit.
     *
     * @var bool
     */
    public $implicit = true;

    /**
     * @var array<string, mixed>
     */
    protected array $data = [];

    /**
     * @param  bool  $requiredWhenGovernorateHasAreas  Customers must pick an area when the governorate offers active ones.
     */
    public function __construct(protected bool $requiredWhenGovernorateHasAreas = false) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $governorateId = $this->data['governorate_id'] ?? null;

        if (blank($governorateId)) {
            if (filled($value)) {
                $fail('اختر المحافظة أولاً قبل اختيار المنطقة.');
            }

            return;
        }

        if (blank($value)) {
            if ($this->requiredWhenGovernorateHasAreas
                && Area::query()->active()->where('governorate_id', $governorateId)->exists()) {
                $fail('اختر المنطقة.');
            }

            return;
        }

        $areaMatchesGovernorate = Area::query()
            ->whereKey($value)
            ->where('governorate_id', $governorateId)
            ->when($this->requiredWhenGovernorateHasAreas, fn ($query) => $query->active())
            ->exists();

        if (! $areaMatchesGovernorate) {
            $fail('المنطقة المختارة غير متاحة في هذه المحافظة.');
        }
    }
}
