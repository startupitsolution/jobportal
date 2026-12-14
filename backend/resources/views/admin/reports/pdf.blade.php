<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1a1a2e; }
        h1 { font-size: 16px; margin: 0 0 4px; }
        .meta { color: #666; margin-bottom: 12px; font-size: 9px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 4px 6px; text-align: left; }
        th { background: #f4f2ff; }
    </style>
</head>
<body>
    <h1>{{ $title }}</h1>
    <div class="meta">
        Period: {{ $range->label() }} ({{ $range->from->format('M j, Y') }} – {{ $range->to->format('M j, Y') }}) ·
        Generated: {{ now()->format('M j, Y H:i') }}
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
</body>
</html>
