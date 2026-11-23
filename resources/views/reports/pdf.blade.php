@php($cell = fn ($column, $value) => str_replace("\u{202F}", "\u{00A0}", $column->format($value)))
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>{{ $table->title }}</title>
    <style>
        @page { margin: 15mm 12mm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 8pt; color: #232c3d; }
        h1 { margin: 0; font-size: 15pt; color: #407d70; }
        .muted { color: #667080; }
        table { width: 100%; border-collapse: collapse; margin-top: 10pt; }
        th { padding: 5pt 4pt; background: #ecf3f0; text-align: left; font-size: 7.5pt; }
        td { padding: 4pt; border-bottom: 0.5pt solid #e6e2d6; vertical-align: top; }
        tr { page-break-inside: avoid; }
        .num { text-align: right; white-space: nowrap; }
        .total td { background: #ecf3f0; font-weight: bold; }
    </style>
</head>
<body>
    <h1>{{ $table->title }}</h1>
    <div class="muted">{{ $company['name'] }} · {{ $period->label() }} · Édité le {{ now()->format('d/m/Y à H:i') }}</div>
    @if ($table->note)<div class="muted">{{ str_replace("\u{202F}", "\u{00A0}", $table->note) }}</div>@endif
    <table>
        <thead><tr>@foreach ($table->columns as $column)<th class="{{ $column->isNumeric() ? 'num' : '' }}">{{ $column->label }}</th>@endforeach</tr></thead>
        <tbody>
            @forelse ($table->rows as $row)
                <tr>@foreach ($table->columns as $column)<td class="{{ $column->isNumeric() ? 'num' : '' }}">{{ $cell($column, $row[$column->key] ?? null) }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ count($table->columns) }}">Aucune donnée sur cette période.</td></tr>
            @endforelse
            @if ($table->totals)
                <tr class="total">@foreach ($table->columns as $i => $column)<td class="{{ $column->isNumeric() ? 'num' : '' }}">{{ $i === 0 ? 'Total' : $cell($column, $table->totals[$column->key] ?? null) }}</td>@endforeach</tr>
            @endif
        </tbody>
    </table>
</body>
</html>
