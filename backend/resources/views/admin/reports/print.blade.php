<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }} — {{ $range->label() }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #1a1a2e; margin: 24px; }
        h1 { font-size: 20px; margin: 0 0 4px; }
        .meta { color: #666; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #ddd; padding: 6px 8px; text-align: left; }
        th { background: #f4f2ff; }
        .footer { margin-top: 16px; color: #999; font-size: 11px; }
        @@media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom:16px">
        <button onclick="window.print()" style="padding:8px 16px;cursor:pointer">Print / Save as PDF</button>
        <button onclick="window.close()" style="padding:8px 16px;cursor:pointer">Close</button>
    </div>
    <h1>{{ $title }}</h1>
    <div class="meta">
        Period: {{ $range->label() }} ({{ $range->from->format('M j, Y') }} – {{ $range->to->format('M j, Y') }})<br>
        Generated: {{ now()->format('M j, Y H:i') }} · Records: {{ count($rows) }}
    </div>
    <table>
        <thead>
            <tr>@foreach($headers as $h)<th>{{ $h }}</th>@endforeach</tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ count($headers) }}">No data for the selected period.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="footer">JobPortal Admin — confidential report</div>
    @if($autoPrint ?? false)
    <script>window.onload = function(){ window.print(); };</script>
    @endif
</body>
</html>
