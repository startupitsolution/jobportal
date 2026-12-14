<?php

namespace App\Services\Reports;

use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Resolves a report date range from a preset or custom from/to params,
 * and derives the equivalent previous period for growth comparisons.
 */
class ReportRange
{
    public const PRESETS = [
        'today' => 'Today',
        'yesterday' => 'Yesterday',
        'last7' => 'Last 7 Days',
        'last30' => 'Last 30 Days',
        'last90' => 'Last 90 Days',
        'this_month' => 'This Month',
        'last_month' => 'Last Month',
        'this_year' => 'This Year',
        'custom' => 'Custom Range',
    ];

    public function __construct(
        public Carbon $from,
        public Carbon $to,
        public Carbon $previousFrom,
        public Carbon $previousTo,
        public string $preset = 'last30',
        public ?string $customFrom = null,
        public ?string $customTo = null,
    ) {}

    public static function resolve(Request $request): self
    {
        $preset = (string) $request->input('preset', 'last30');
        if (!isset(self::PRESETS[$preset])) {
            $preset = 'last30';
        }

        $now = now();
        [$from, $to] = match ($preset) {
            'today' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'yesterday' => [$now->copy()->subDay()->startOfDay(), $now->copy()->subDay()->endOfDay()],
            'last7' => [$now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay()],
            'last30' => [$now->copy()->subDays(29)->startOfDay(), $now->copy()->endOfDay()],
            'last90' => [$now->copy()->subDays(89)->startOfDay(), $now->copy()->endOfDay()],
            'this_month' => [$now->copy()->startOfMonth(), $now->copy()->endOfDay()],
            'last_month' => [
                $now->copy()->subMonthNoOverflow()->startOfMonth(),
                $now->copy()->subMonthNoOverflow()->endOfMonth(),
            ],
            'this_year' => [$now->copy()->startOfYear(), $now->copy()->endOfDay()],
            'custom' => [
                $request->filled('from')
                    ? Carbon::parse($request->from)->startOfDay()
                    : $now->copy()->subDays(29)->startOfDay(),
                $request->filled('to')
                    ? Carbon::parse($request->to)->endOfDay()
                    : $now->copy()->endOfDay(),
            ],
            default => [$now->copy()->subDays(29)->startOfDay(), $now->copy()->endOfDay()],
        };

        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        $days = max(1, (int) $from->diffInDays($to) + 1);
        $previousTo = $from->copy()->subSecond();
        $previousFrom = $previousTo->copy()->subDays($days)->addSecond();

        return new self(
            $from,
            $to,
            $previousFrom,
            $previousTo,
            $preset,
            $request->input('from'),
            $request->input('to'),
        );
    }

    public function label(): string
    {
        if ($this->preset === 'custom') {
            return $this->from->format('M j, Y') . ' – ' . $this->to->format('M j, Y');
        }
        return self::PRESETS[$this->preset] ?? 'Custom Range';
    }

    public function days(): int
    {
        return max(1, (int) $this->from->diffInDays($this->to) + 1);
    }

    /**
     * Bucket granularity for time-series queries: 'day' or 'month'.
     */
    public function bucket(): string
    {
        return $this->days() <= 62 ? 'day' : 'month';
    }

    /**
     * SQL date expression producing bucket keys matching bucketLabels().
     */
    public function bucketExpression(string $column): string
    {
        return $this->bucket() === 'day'
            ? "DATE({$column})"
            : "DATE_FORMAT({$column}, '%Y-%m')";
    }

    /**
     * Ordered list of bucket keys covering the whole range (zero-filled
     * by callers). Keys match bucketExpression() output.
     */
    public function bucketLabels(): array
    {
        $labels = [];
        $cursor = $this->bucket() === 'day'
            ? $this->from->copy()->startOfDay()
            : $this->from->copy()->startOfMonth();
        $end = $this->to->copy();

        while ($cursor->lte($end)) {
            $labels[] = $this->bucket() === 'day'
                ? $cursor->toDateString()
                : $cursor->format('Y-m');
            $cursor = $this->bucket() === 'day' ? $cursor->addDay() : $cursor->addMonth();
        }

        return $labels;
    }

    /**
     * Human-friendly axis label for a bucket key.
     */
    public function bucketLabel(string $key): string
    {
        return $this->bucket() === 'day'
            ? Carbon::parse($key)->format('M j')
            : Carbon::createFromFormat('Y-m', $key)->format('M Y');
    }

    public function queryParams(array $extra = []): array
    {
        return array_filter(array_merge([
            'preset' => $this->preset,
            'from' => $this->customFrom,
            'to' => $this->customTo,
        ], $extra), fn ($v) => $v !== null && $v !== '');
    }

    public function cacheKey(string $suffix): string
    {
        return 'reports.' . md5($this->from->toDateTimeString() . '|' . $this->to->toDateTimeString()) . '.' . $suffix;
    }
}
