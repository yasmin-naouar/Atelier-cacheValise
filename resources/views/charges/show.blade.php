@php([$label, $tone] = $charge->state())
@php($due = bccomp($charge->remaining(), '0', 3) > 0)
<x-app-layout :title="$charge->number" section="Charges">
    <a class="d-inline-block mb-3" href="{{ route('charges.index') }}"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Toutes les charges</a>
    <x-page-header :title="$charge->number" eyebrow="Charge · {{ $charge->category->label() }}" :subtitle="$charge->label">
        @unless ($charge->isCancelled())
            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-outline-soft" type="button" data-bs-toggle="modal" data-bs-target="#charge-cancel">Annuler la charge</button>
                <button class="btn btn-outline-soft" type="button" data-bs-toggle="modal" data-bs-target="#charge-edit">Modifier</button>
                @if ($due)<button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#payment-create">Enregistrer un paiement</button>@endif
            </div>
        @endunless
    </x-page-header>

    <div class="row g-4">
        <div class="col-lg-7"><section class="card h-100"><div class="card-body">
            <h2 class="h5 mb-3">Informations</h2>
            <dl class="facts mb-4">
                <dt>État</dt><dd><x-status-pill :tone="$tone">{{ $label }}</x-status-pill></dd>
                @if ($charge->isCancelled())<dt>Motif</dt><dd>{{ $charge->cancel_reason }}</dd>@endif
                <dt>Lot</dt><dd><a href="{{ route('lots.show', $charge->lot_id) }}">{{ $charge->lot->number }}</a> · {{ $charge->lot->product->name }}</dd>
                <dt>Fournisseur</dt><dd>@if ($charge->supplier)<a href="{{ route('suppliers.show', $charge->supplier_id) }}">{{ $charge->supplier->name }}</a>@else — @endif</dd>
                <dt>Date de charge</dt><dd>{{ $charge->charge_date->format('d/m/Y') }}</dd>
                <dt>Quantité</dt><dd>{{ \App\Support\Money::quantity($charge->quantity) }} {{ $charge->unit }}</dd>
                <dt>Prix unitaire</dt><dd>{{ \App\Support\Money::format($charge->unit_price) }}</dd>
            </dl>
            <div class="figures">
                <div><span>Montant</span><strong>{{ \App\Support\Money::format($charge->amount) }}</strong></div>
                <div><span>Payé</span><strong>{{ \App\Support\Money::format($charge->paid()) }}</strong></div>
                <div class="figure-main"><span>Reste à payer</span><strong>{{ \App\Support\Money::format($charge->remaining()) }}</strong></div>
            </div>
        </div></section></div>
        <div class="col-lg-5"><section class="card h-100"><div class="card-body">
            <h2 class="h5 mb-3">Historique</h2>
            <x-history :activities="$charge->activities" />
        </div></section></div>
    </div>

    <h2 class="h5 mt-4 mb-3">Paiements</h2>
    @include('payments.table', ['show' => 'none'])
    @include('payments.modals', ['payable' => $charge, 'word' => 'paiement', 'payUrl' => route('charges.pay', $charge), 'cancelRoute' => 'charges.payments.cancel'])

    @unless ($charge->isCancelled())
        <x-form-modal id="charge-edit" title="Modifier {{ $charge->number }}" :action="route('charges.update', $charge)" method="PUT">
            @include('charges.fields', ['form' => 'charge-edit', 'charge' => $charge])
        </x-form-modal>
        <x-form-modal id="charge-cancel" title="Annuler {{ $charge->number }}" subtitle="La charge ne comptera plus dans le coût du lot. Ses paiements doivent être annulés avant." :action="route('charges.cancel', $charge)" submit="Annuler définitivement la charge" tone="danger">
            <x-field form="charge-cancel" name="reason" type="textarea" label="Motif" required minlength="3" maxlength="500" />
        </x-form-modal>
    @endunless
</x-app-layout>
