{{-- $show: 'none' on the page of what is paid (with cancel buttons), otherwise 'charge' or 'sale'. --}}
<div class="card table-card"><div class="table-responsive">
    <table class="table">
        <thead><tr>
            <th scope="col">Date</th>
            @if ($show === 'sale')<th scope="col">Facture</th><th scope="col" class="d-none d-md-table-cell">Client</th>@endif
            @if ($show === 'charge')<th scope="col">Charge</th><th scope="col" class="d-none d-md-table-cell">Fournisseur</th>@endif
            <th scope="col">Mode</th><th scope="col" class="d-none d-md-table-cell">Référence</th>
            <th scope="col" class="text-end">Montant</th><th scope="col">État</th>
            @if ($show === 'none')<th scope="col">Action</th>@endif
        </tr></thead>
        <tbody>
            @forelse ($payments as $payment)
                <tr>
                    <td>{{ $payment->payment_date->format('d/m/Y') }}</td>
                    @if ($show === 'sale')
                        <td class="text-nowrap"><a class="text-reset" href="{{ $payment->payableUrl() }}">{{ $payment->sale->number }}</a></td>
                        <td class="d-none d-md-table-cell">{{ $payment->sale->clientLabel() }}</td>
                    @elseif ($show === 'charge')
                        <td class="text-nowrap"><a class="text-reset" href="{{ $payment->payableUrl() }}">{{ $payment->charge->number }}</a></td>
                        <td class="d-none d-md-table-cell">{{ $payment->charge->supplier?->name ?? '—' }}</td>
                    @endif
                    <td>{{ $payment->method->label() }}</td>
                    <td class="d-none d-md-table-cell">{{ $payment->reference ?? '—' }}</td>
                    <td class="text-end text-nowrap">{{ \App\Support\Money::format($payment->amount) }}</td>
                    <td>
                        <x-status-pill :tone="$payment->cancelled_at ? 'red' : 'green'">{{ $payment->cancelled_at ? 'Annulé' : 'Validé' }}</x-status-pill>
                        @if ($payment->cancelled_at)<div class="small text-secondary mt-1">{{ $payment->cancel_reason }}</div>@endif
                    </td>
                    @if ($show === 'none')
                        <td>@unless ($payment->cancelled_at)<button class="btn btn-sm btn-outline-soft" type="button" data-bs-toggle="modal" data-bs-target="#payment-{{ $payment->id }}">Annuler</button>@endunless</td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-secondary py-5">Aucun paiement.</td></tr>
            @endforelse
        </tbody>
    </table>
</div></div>
