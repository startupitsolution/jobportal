<?php

namespace App\Support;

/**
 * Centralized salary formatting — Indian locale conventions.
 *
 * Examples:
 *   yearly  800000–1500000  → ₹8–15 LPA
 *   yearly  400000–800000   → ₹4–8 LPA
 *   monthly 25000–40000     → ₹25,000–₹40,000/month
 *   hidden / empty          → null (caller shows "Salary not disclosed")
 */
class Salary
{
    /**
     * @param  float|int|string|null  $min
     * @param  float|int|string|null  $max
     * @param  string  $currency  ISO code, e.g. INR, USD
     * @param  string  $period   yearly|monthly|hourly|...
     */
    public static function format($min, $max, string $currency = 'INR', string $period = 'yearly'): ?string
    {
        $min = is_numeric($min) ? (float) $min : null;
        $max = is_numeric($max) ? (float) $max : null;

        if (!$min && !$max) {
            return null;
        }

        $period = strtolower($period);
        $isInr = strtoupper($currency) === 'INR';

        // Yearly INR amounts >= 1,00,000 are conventionally shown in LPA.
        if ($isInr && $period === 'yearly') {
            $lpa = fn ($v) => self::lpa($v);
            if ($min && $max) {
                return '₹' . $lpa($min) . '–' . $lpa($max) . ' LPA';
            }
            $v = $min ?: $max;
            return '₹' . $lpa($v) . ' LPA';
        }

        // Everything else: exact grouped numbers with period suffix.
        $fmt = fn ($v) => self::grouped($v, $isInr);
        $symbol = $isInr ? '₹' : strtoupper($currency) . ' ';

        $range = ($min && $max)
            ? $symbol . $fmt($min) . '–' . $symbol . $fmt($max)
            : $symbol . $fmt($min ?: $max);

        return $range . ' / ' . self::periodLabel($period);
    }

    /** 800000 → "8", 1500000 → "15", 425000 → "4.25" */
    private static function lpa(float $v): string
    {
        $lpa = $v / 100000;
        // Trim trailing zeros: 8.00 → 8, 4.25 → 4.25
        $s = rtrim(rtrim(number_format($lpa, 2, '.', ''), '0'), '.');
        return $s === '' ? '0' : $s;
    }

    private static function grouped(float $v, bool $inr): string
    {
        if ($inr) {
            // Indian digit grouping: 25,000 / 1,50,000 / 12,50,000
            return self::indianGroup($v);
        }
        return number_format($v);
    }

    /** Indian-style grouping (last 3 digits, then pairs). */
    private static function indianGroup(float $v): string
    {
        $int = (int) round($v);
        $s = (string) $int;
        $len = strlen($s);
        if ($len <= 3) {
            return $s;
        }
        $last3 = substr($s, -3);
        $rest = substr($s, 0, -3);
        // group $rest in pairs from the right
        $groups = [];
        while (strlen($rest) > 2) {
            array_unshift($groups, substr($rest, -2));
            $rest = substr($rest, 0, -2);
        }
        if ($rest !== '') {
            array_unshift($groups, $rest);
        }
        return implode(',', $groups) . ',' . $last3;
    }

    private static function periodLabel(string $period): string
    {
        return match ($period) {
            'yearly', 'annual', 'year' => 'year',
            'monthly', 'month' => 'month',
            'hourly', 'hour' => 'hour',
            'weekly', 'week' => 'week',
            'daily', 'day' => 'day',
            default => $period,
        };
    }
}
