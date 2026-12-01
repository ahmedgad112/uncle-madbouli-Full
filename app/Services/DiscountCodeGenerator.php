<?php

namespace App\Services;

use App\Models\DiscountCode;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DiscountCodeGenerator
{
    private const RANDOM_LENGTH = 6;

    private const MAX_ATTEMPTS_MULTIPLIER = 40;

    /**
     * @return list<string>
     */
    public function generateUnique(int $quantity, ?string $prefix = null): array
    {
        $normalizedPrefix = $this->normalizePrefix($prefix);
        $codes = [];
        $attempts = 0;
        $maxAttempts = max(100, $quantity * self::MAX_ATTEMPTS_MULTIPLIER);

        while (count($codes) < $quantity) {
            if (++$attempts > $maxAttempts) {
                throw ValidationException::withMessages([
                    'quantity' => 'تعذر توليد العدد المطلوب من الأكواد الفريدة. قلّل العدد أو غيّر البادئة.',
                ]);
            }

            $candidate = $normalizedPrefix.strtoupper(Str::random(self::RANDOM_LENGTH));

            if (isset($codes[$candidate])) {
                continue;
            }

            $codes[$candidate] = true;
        }

        $candidates = array_keys($codes);

        $existing = DiscountCode::query()
            ->whereIn('code', $candidates)
            ->pluck('code')
            ->all();

        if ($existing === []) {
            return $candidates;
        }

        $existingLookup = array_fill_keys($existing, true);
        $unique = array_values(array_filter(
            $candidates,
            fn (string $code): bool => ! isset($existingLookup[$code]),
        ));

        while (count($unique) < $quantity) {
            if (++$attempts > $maxAttempts) {
                throw ValidationException::withMessages([
                    'quantity' => 'تعذر توليد العدد المطلوب من الأكواد الفريدة. قلّل العدد أو غيّر البادئة.',
                ]);
            }

            $candidate = $normalizedPrefix.strtoupper(Str::random(self::RANDOM_LENGTH));

            if (isset($existingLookup[$candidate]) || in_array($candidate, $unique, true)) {
                continue;
            }

            if (DiscountCode::query()->where('code', $candidate)->exists()) {
                $existingLookup[$candidate] = true;

                continue;
            }

            $unique[] = $candidate;
        }

        return array_slice($unique, 0, $quantity);
    }

    private function normalizePrefix(?string $prefix): string
    {
        if ($prefix === null || trim($prefix) === '') {
            return '';
        }

        $normalized = rtrim(DiscountCode::normalizeCode($prefix), '-');

        if ($normalized === '') {
            return '';
        }

        $withSeparator = $normalized.'-';

        if (strlen($withSeparator) + self::RANDOM_LENGTH > 50) {
            throw ValidationException::withMessages([
                'prefix' => 'البادئة طويلة جدًا بالنسبة لطول الكود المسموح.',
            ]);
        }

        return $withSeparator;
    }
}
