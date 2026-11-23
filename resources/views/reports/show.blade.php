<x-app-layout :title="$table->title" section="Rapports">
    <a class="d-inline-block mb-3" href="{{ route('reports.index', $period->query()) }}"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Tous les rapports</a>
    <x-page-header :title="$table->title" eyebrow="Rapport" :subtitle="$period->label()">
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-soft" href="{{ route('reports.pdf', ['report' => $report] + $period->query()) }}"><i class="bi bi-file-earmark-pdf me-1" aria-hidden="true"></i>PDF</a>
            <a class="btn btn-outline-soft" href="{{ route('reports.excel', ['report' => $report] + $period->query()) }}"><i class="bi bi-file-earmark-excel me-1" aria-hidden="true"></i>Excel</a>
        </div>
    </x-page-header>
    @include('reports.period')
    @if ($table->note)<div class="note mb-3">{{ $table->note }}</div>@endif
    @if (count($table->rows) > $limit)<div class="note mb-3">Les {{ $limit }} premières lignes sur {{ count($table->rows) }}. Le total et l’export Excel comprennent tout.</div>@endif

    <div class="card table-card"><div class="table-responsive"><table class="table">
        <thead><tr>@foreach ($table->columns as $column)<th scope="col" @class(['text-end' => $column->isNumeric()])>{{ $column->label }}</th>@endforeach</tr></thead>
        <tbody>
            @forelse (array_slice($table->rows, 0, $limit) as $row)
                <tr>@foreach ($table->columns as $column)<td @class(['text-end text-nowrap' => $column->isNumeric(), 'text-nowrap' => $column->type === 'date'])>{{ $column->format($row[$column->key] ?? null) }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ count($table->columns) }}" class="text-center text-secondary py-5">Aucune donnée sur cette période.</td></tr>
            @endforelse
        </tbody>
        @if ($table->totals)
            <tfoot><tr class="fw-bold">@foreach ($table->columns as $i => $column)<td @class(['text-end text-nowrap' => $column->isNumeric()])>{{ $i === 0 ? 'Total' : $column->format($table->totals[$column->key] ?? null) }}</td>@endforeach</tr></tfoot>
        @endif
    </table></div></div>
</x-app-layout>
