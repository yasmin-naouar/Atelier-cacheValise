<div class="card table-card"><div class="table-responsive">
    <table class="table">
        <thead><tr>
            <th scope="col">N° facture</th><th scope="col" class="d-none d-md-table-cell">Client</th><th scope="col" class="d-none d-md-table-cell">Date</th>
            <th scope="col" class="text-end">Montant</th><th scope="col" class="text-end d-none d-md-table-cell">Reste</th><th scope="col">État</th>
        </tr></thead>
        <tbody>
            @forelse ($sales as $sale)
                @php([$label, $tone] = $sale->state())
                <tr>
                    <td class="fw-semibold text-nowrap"><a class="text-reset" href="{{ route('sales.show', $sale) }}">{{ $sale->title() }}</a></td>
                    <td class="d-none d-md-table-cell">{{ $sale->clientLabel() }}</td>
                    <td class="d-none d-md-table-cell">{{ $sale->sale_date->format('d/m/Y') }}</td>
                    <td class="text-end text-nowrap">{{ \App\Support\Money::format($sale->total) }}</td>
                    <td class="text-end text-nowrap d-none d-md-table-cell">{{ $sale->isValidated() ? \App\Support\Money::format($sale->remaining()) : '—' }}</td>
                    <td><x-status-pill :tone="$tone">{{ $label }}</x-status-pill></td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-secondary py-5">{{ $empty }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div></div>
