<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\Reports\AnalyticsService;
use App\Services\Reports\ReportRange;
use App\Services\Reports\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ReportController extends Controller
{
    public function __construct(
        private AnalyticsService $analytics,
        private ReportService $reports,
    ) {}

    public function index(Request $request)
    {
        $range = ReportRange::resolve($request);

        $compare = $request->boolean('compare', true);

        return view('admin.reports.index', [
            'range' => $range,
            'presets' => ReportRange::PRESETS,
            'kpis' => $this->analytics->kpis($range, $compare),
            'charts' => $this->analytics->charts($range),
            'reports' => $this->reports->titles(),
        ]);
    }

    /**
     * JSON feed for AJAX refresh of KPIs and charts.
     */
    public function analyticsData(Request $request)
    {
        $range = ReportRange::resolve($request);
        $compare = $request->boolean('compare', true);

        return response()->json([
            'range' => $range->label(),
            'updated_at' => now()->toDateTimeString(),
            'kpis' => $this->analytics->kpis($range, $compare),
            'charts' => $this->analytics->charts($range),
        ]);
    }

    public function show(Request $request, string $type)
    {
        $range = ReportRange::resolve($request);
        $filters = $this->reports->filters($type, $request);
        $data = $this->reports->detail($type, $range, $filters);

        return view('admin.reports.show', [
            'type' => $type,
            'title' => $this->reports->titles()[$type],
            'range' => $range,
            'presets' => ReportRange::PRESETS,
            'filters' => $filters,
            'data' => $data,
        ]);
    }

    public function export(Request $request, string $type)
    {
        $range = ReportRange::resolve($request);

        if ($type === 'analytics') {
            return $this->exportAnalytics($request, $range);
        }

        $filters = $this->reports->filters($type, $request);
        [$headers, $rows] = $this->reports->export($type, $range, $filters);

        $this->auditExport($type, $range, $request);

        $format = $request->input('format', 'csv');
        $filename = "{$type}-{$range->from->toDateString()}_to_{$range->to->toDateString()}";

        return match ($format) {
            'xls' => $this->exportXls($filename, $headers, $rows),
            'pdf' => $this->exportPdf($request, $type, $range, $headers, $rows),
            'print' => $this->exportPrint($request, $type, $range, $headers, $rows),
            default => $this->exportCsv($filename, $headers, $rows),
        };
    }

    private function exportCsv(string $filename, array $headers, array $rows)
    {
        $csv = "\xEF\xBB\xBF" . implode(',', $headers) . "\n";
        foreach ($rows as $row) {
            $csv .= implode(',', array_map(
                fn ($c) => '"' . str_replace('"', '""', (string) $c) . '"',
                $row
            )) . "\n";
        }

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}.csv\"",
        ]);
    }

    /**
     * Excel-compatible SpreadsheetML 2003 export (.xls) — opens natively
     * in Excel/LibreOffice without extra dependencies.
     */
    private function exportXls(string $filename, array $headers, array $rows)
    {
        $xml = '<?xml version="1.0"?>' . "\n" .
            '<?mso-application progid="Excel.Sheet"?>' . "\n" .
            '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" ' .
            'xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">' .
            '<Worksheet ss:Name="Report"><Table>';

        $xml .= '<Row>' . implode('', array_map(
            fn ($h) => '<Cell><Data ss:Type="String">' . htmlspecialchars((string) $h, ENT_XML1) . '</Data></Cell>',
            $headers
        )) . '</Row>';

        foreach ($rows as $row) {
            $xml .= '<Row>' . implode('', array_map(function ($c) {
                $c = (string) $c;
                $type = is_numeric($c) ? 'Number' : 'String';
                return '<Cell><Data ss:Type="' . $type . '">' . htmlspecialchars($c, ENT_XML1) . '</Data></Cell>';
            }, $row)) . '</Row>';
        }

        $xml .= '</Table></Worksheet></Workbook>';

        return response($xml, 200, [
            'Content-Type' => 'application/vnd.ms-excel',
            'Content-Disposition' => "attachment; filename=\"{$filename}.xls\"",
        ]);
    }

    private function exportPdf(Request $request, string $type, ReportRange $range, array $headers, array $rows)
    {
        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.reports.pdf', [
                'type' => $type,
                'title' => $this->reports->titles()[$type] ?? $type,
                'range' => $range,
                'headers' => $headers,
                'rows' => $rows,
            ]);
            return $pdf->download("{$type}-{$range->from->toDateString()}_to_{$range->to->toDateString()}.pdf");
        }

        // Fallback: print-optimized view (user can Save as PDF).
        return $this->exportPrint($request, $type, $range, $headers, $rows);
    }

    private function exportPrint(Request $request, string $type, ReportRange $range, array $headers, array $rows)
    {
        return response()->view('admin.reports.print', [
            'type' => $type,
            'title' => $this->reports->titles()[$type] ?? $type,
            'range' => $range,
            'headers' => $headers,
            'rows' => $rows,
            'autoPrint' => $request->boolean('auto'),
        ]);
    }

    private function exportAnalytics(Request $request, ReportRange $range)
    {
        $kpis = $this->analytics->kpis($range, $request->boolean('compare', true));
        $headers = ['Metric', 'Value', 'Growth %', 'Direction'];
        $rows = [];
        foreach ($kpis as $k) {
            $rows[] = [$k['label'], $k['raw_value'], $k['growth'] ?? '', $k['direction']];
        }

        $this->auditExport('analytics', $range, $request);

        return $this->exportCsv("analytics-{$range->from->toDateString()}_to_{$range->to->toDateString()}", $headers, $rows);
    }

    private function auditExport(string $type, ReportRange $range, Request $request): void
    {
        try {
            AuditLog::create([
                'user_id' => $request->user()?->id,
                'action' => 'report.export',
                'auditable_type' => 'report',
                'auditable_id' => $type,
                'new_values' => [
                    'format' => $request->input('format', 'csv'),
                    'from' => $range->from->toDateString(),
                    'to' => $range->to->toDateString(),
                ],
                'ip_address' => $request->ip(),
            ]);
        } catch (\Throwable) {
            // Audit logging must never break exports.
        }
    }
}
