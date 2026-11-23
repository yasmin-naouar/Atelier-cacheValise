<div class="card table-card"><div class="table-responsive">
    <table class="table">
        <thead><tr>
            <th scope="col">N° de pièce</th><th scope="col" class="d-none d-md-table-cell">Date</th>
            @if ($showLot)<th scope="col" class="d-none d-md-table-cell">Lot</th>@endif
            <th scope="col" class="d-none d-lg-table-cell">Catégorie</th><th scope="col">Désignation</th>
            <th scope="col" class="text-end">Montant</th><th scope="col" class="text-end d-none d-md-table-cell">Reste</th><th scope="col">État</th>
        </tr></thead>
        <tbody>
            @forelse ($charges as $charge)
                @php([$label, $tone] = $charge->state())
                <tr>
                    <td class="fw-semibold text-nowrap"><a class="text-reset" href="{{ route('charges.show', $charge) }}">{{ $charge->number }}</a></td>
                    <td class="d-none d-md-table-cell">{{ $charge->charge_date->format('d/m/Y') }}</td>
                    @if ($showLot)<td class="d-none d-md-table-cell text-nowrap"><a class="text-reset" href="{{ route('lots.show', $charge->lot_id) }}">{{ $charge->lot->number }}</a></td>@endif
                    <td class="d-none d-lg-table-cell">{{ $charge->category->label() }}</td>
                    <td>{{ $charge->label }}</td>
                    <td class="text-end text-nowrap">{{ \App\Support\Money::format($charge->amount) }}</td>
                    <td class="text-end text-nowrap d-none d-md-table-cell">{{ \App\Support\Money::format($charge->remaining()) }}</td>
                    <td><x-status-pill :tone="$tone">{{ $label }}</x-status-pill></td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-secondary py-5">{{ $empty }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div></div>
