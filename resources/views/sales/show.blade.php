@php([$label, $tone] = $sale->state())
<x-app-layout :title="$sale->title()" section="Factures">
    <a class="d-inline-block mb-3" href="{{ route('sales.index') }}"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Toutes les factures</a>
    <x-page-header :title="$sale->title()" eyebrow="Facture" :subtitle="$sale->clientLabel()">
        <div class="d-flex flex-wrap gap-2">
            @if ($sale->isDraft())
                <button class="btn btn-outline-soft" type="button" data-bs-toggle="modal" data-bs-target="#sale-delete">Supprimer</button>
                <a class="btn btn-outline-soft" href="{{ route('sales.edit', $sale) }}">Modifier</a>
                <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#sale-validate">Valider la facture</button>
            @else
                @if ($sale->isValidated())<button class="btn btn-outline-soft" type="button" data-bs-toggle="modal" data-bs-target="#sale-cancel">Annuler la facture</button>@endif
                <a class="btn btn-outline-soft" href="{{ route('sales.pdf', $sale) }}" target="_blank" rel="noopener"><i class="bi bi-file-earmark-pdf me-1" aria-hidden="true"></i>PDF / Imprimer</a>
                @if ($sale->isDue())<button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#payment-create">Enregistrer un règlement</button>@endif
            @endif
        </div>
    </x-page-header>

    @foreach ($overselling as $row)
        <div class="note mb-3" role="status">Le lot {{ $row['lot']->number }} n’a plus que {{ max(0, $row['remaining']) }} unités restantes, et cette facture en vend {{ $row['asked'] }}. La vente reste possible.</div>
    @endforeach

    <div class="row g-4">
        <div class="col-lg-7"><section class="card h-100"><div class="card-body">
            <h2 class="h5 mb-3">Informations</h2>
            <dl class="facts mb-4">
                <dt>État</dt><dd><x-status-pill :tone="$tone">{{ $label }}</x-status-pill></dd>
                @if ($sale->cancel_reason)<dt>Motif</dt><dd>{{ $sale->cancel_reason }}</dd>@endif
                <dt>Client</dt><dd>@if ($sale->client)<a href="{{ route('clients.show', $sale->client_id) }}">{{ $sale->clientLabel() }}</a>@else{{ $sale->clientLabel() }}@endif</dd>
                <dt>Date</dt><dd>{{ $sale->sale_date->format('d/m/Y') }}</dd>
                <dt>Observations</dt><dd class="pre-line">{{ $sale->notes ?? '—' }}</dd>
            </dl>
            @unless ($sale->isDraft())
                <div class="figures">
                    <div><span>Total</span><strong>{{ \App\Support\Money::format($sale->total) }}</strong></div>
                    <div><span>Encaissé</span><strong>{{ \App\Support\Money::format($sale->paid()) }}</strong></div>
                    <div class="figure-main"><span>Reste à payer</span><strong>{{ \App\Support\Money::format($sale->remaining()) }}</strong></div>
                    @if ($sale->isValidated())
                        <div><span>Coût des produits</span><strong>{{ \App\Support\Money::format($sale->cost()) }}</strong></div>
                        <div><span>Marge brute</span><strong>{{ \App\Support\Money::format($sale->margin()) }}</strong></div>
                    @endif
                </div>
            @endunless
        </div></section></div>
        <div class="col-lg-5"><section class="card h-100"><div class="card-body">
            <h2 class="h5 mb-3">Historique</h2>
            <x-history :activities="$sale->activities" />
        </div></section></div>
    </div>

    <h2 class="h5 mt-4 mb-3">Lignes</h2>
    <div class="card table-card"><div class="table-responsive">
        <table class="table">
            <thead><tr><th scope="col">Produit</th><th scope="col" class="d-none d-md-table-cell">Lot</th><th scope="col" class="text-end">Qté</th><th scope="col" class="text-end">Prix unitaire</th><th scope="col" class="text-end d-none d-md-table-cell">Remise</th><th scope="col" class="text-end">Total</th></tr></thead>
            <tbody>
                @foreach ($sale->lines as $line)
                    <tr>
                        <td>{{ $line->label() }}</td>
                        <td class="d-none d-md-table-cell text-nowrap"><a class="text-reset" href="{{ route('lots.show', $line->lot_id) }}">{{ $line->lot->number }}</a></td>
                        <td class="text-end">{{ $line->quantity }}</td>
                        <td class="text-end text-nowrap">{{ \App\Support\Money::format($line->unit_price) }}</td>
                        <td class="text-end text-nowrap d-none d-md-table-cell">{{ \App\Support\Money::format($line->discount) }}</td>
                        <td class="text-end text-nowrap fw-semibold">{{ \App\Support\Money::format($line->total) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr><td colspan="6" class="text-end">
                    Sous-total {{ \App\Support\Money::format($sale->subtotal) }} · Remises {{ \App\Support\Money::format($sale->discount_total) }} ·
                    <strong>Total à payer {{ \App\Support\Money::format($sale->total) }}</strong>
                </td></tr>
            </tfoot>
        </table>
    </div></div>

    @if ($sale->isDraft())
        <x-form-modal id="sale-validate" title="Valider la facture ?" subtitle="Elle reçoit son numéro et ne peut plus être modifiée." :action="route('sales.validate', $sale)" submit="Valider la facture">
            <p class="mb-0">Total à payer : <strong>{{ \App\Support\Money::format($sale->total) }}</strong>. Le coût de chaque lot est enregistré avec la vente.</p>
        </x-form-modal>
        <x-form-modal id="sale-delete" title="Supprimer ce brouillon ?" :action="route('sales.destroy', $sale)" method="DELETE" submit="Supprimer" tone="danger">
            <p class="mb-0">Il n’a pas encore de numéro. Cette opération est définitive.</p>
        </x-form-modal>
    @else
        <h2 class="h5 mt-4 mb-3">Règlements</h2>
        @include('payments.table', ['show' => 'none'])
        @include('payments.modals', ['payable' => $sale, 'word' => 'règlement', 'payUrl' => route('sales.pay', $sale), 'cancelRoute' => 'sales.payments.cancel'])
        @if ($sale->isValidated())
            <x-form-modal id="sale-cancel" title="Annuler {{ $sale->number }}" subtitle="Le numéro est conservé. Les règlements doivent être annulés avant." :action="route('sales.cancel', $sale)" submit="Annuler définitivement la facture" tone="danger">
                <x-field form="sale-cancel" name="reason" type="textarea" label="Motif" required minlength="3" maxlength="500" />
            </x-form-modal>
        @endif
    @endif
</x-app-layout>
