<?php

namespace App\Services\Reports;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

abstract class BaseReportService
{
    abstract public function key(): string;

    /** KPI cards for the detail page. */
    abstract public function summary(ReportRange $r): array;

    /** Chart configs: each ['title','type','labels','datasets']. */
    abstract public function charts(ReportRange $r): array;

    /** Table column definitions: ['key','label','sortable']. */
    abstract public function columns(): array;

    /** Options for filter dropdowns: ['filter_key' => ['value' => 'Label']]. */
    abstract public function filterOptions(): array;

    /** Filter keys this report accepts (validated by ReportService). */
    abstract public function allowedFilters(): array;

    abstract protected function baseQuery(ReportRange $r, array $f): Builder;

    abstract protected function mapRow($model): array;

    abstract protected function exportHeaders(): array;

    public function table(ReportRange $r, array $f): LengthAwarePaginator
    {
        $q = $this->baseQuery($r, $f);
        $this->applySort($q, $f);

        $paginator = $q->paginate(15)->withQueryString();
        $paginator->setCollection($paginator->getCollection()->map(
            fn ($model) => $this->mapRow($model)
        ));

        return $paginator;
    }

    /** @return array{0: array, 1: array} headers + rows */
    public function exportRows(ReportRange $r, array $f): array
    {
        $q = $this->baseQuery($r, $f);
        $this->applySort($q, $f);
        $rows = $q->limit(10000)->get()
            ->map(fn ($model) => array_values($this->mapRow($model)))
            ->all();

        return [$this->exportHeaders(), $rows];
    }

    /** Sortable column map: sort key => query expression. */
    protected function sortable(): array
    {
        return [];
    }

    protected function defaultSort(): string
    {
        return 'created_at';
    }

    protected function applySort(Builder $q, array $f): void
    {
        $sort = $f['sort'] ?? null;
        $dir = strtolower((string) ($f['dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $allowed = $this->sortable();

        if ($sort && isset($allowed[$sort])) {
            $q->orderBy($allowed[$sort], $dir);
        } else {
            $q->orderBy($this->defaultSort(), $dir);
        }
    }

    protected function applySearch(Builder $q, ?string $term, array $columns): void
    {
        $term = trim((string) $term);
        if ($term === '') {
            return;
        }
        $q->where(function (Builder $w) use ($term, $columns) {
            foreach ($columns as $i => $col) {
                $method = $i === 0 ? 'where' : 'orWhere';
                $w->{$method}($col, 'like', "%{$term}%");
            }
        });
    }

    protected function growth(float $current, float $previous): ?float
    {
        if ($previous <= 0) {
            return null;
        }
        return round((($current - $previous) / $previous) * 100, 1);
    }

    /** Bucketed daily/monthly counts helper for simple trend charts.
     *  $queryForRange receives the SQL bucket expression for $dateColumn. */
    protected function dailyCounts(ReportRange $r, string $dateColumn, callable $queryForRange): array
    {
        $labels = $r->bucketLabels();
        $data = array_fill(0, count($labels), 0);
        $index = array_flip($labels);
        $expr = $r->bucketExpression($dateColumn);

        $rows = $queryForRange($expr);
        foreach ($rows as $row) {
            if (isset($index[$row->bucket])) {
                $data[$index[$row->bucket]] = (int) $row->total;
            }
        }

        return [
            'labels' => array_map(fn ($k) => $r->bucketLabel($k), $labels),
            'data' => $data,
        ];
    }
}
