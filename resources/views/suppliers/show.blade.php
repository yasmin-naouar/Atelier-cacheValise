<x-app-layout :title="$supplier->name" section="Fournisseurs">
    <a class="d-inline-block mb-3" href="{{ route('suppliers.index') }}"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Tous les fournisseurs</a>
    <x-page-header :title="$supplier->name" eyebrow="Fournisseur · {{ $supplier->type->label() }}">
        <div class="d-flex flex-wrap gap-2">
            @if ($supplier->charges_count === 0)
                <button class="btn btn-outline-soft" type="button" data-bs-toggle="modal" data-bs-target="#supplier-delete">Supprimer</button>
            @endif
            <button class="btn btn-outline-soft" type="button" data-bs-toggle="modal" data-bs-target="#supplier-edit">Modifier</button>
        </div>
    </x-page-header>

    <div class="row g-4">
        <div class="col-lg-7"><section class="card h-100"><div class="card-body">
            <h2 class="h5 mb-3">Informations</h2>
            <dl class="facts mb-4">
                <dt>Contact</dt><dd>{{ $supplier->contact ?? '—' }}</dd>
                <dt>Téléphone</dt><dd>{{ $supplier->phone ?? '—' }}</dd>
                <dt>Adresse</dt><dd>{{ $supplier->address ?? '—' }}</dd>
                <dt>Ville</dt><dd>{{ $supplier->city ?? '—' }}</dd>
            </dl>
            <div class="figures">
                <div><span>Charges engagées</span><strong>{{ \App\Support\Money::format($supplier->charged_total) }}</strong></div>
                <div><span>Payé</span><strong>{{ \App\Support\Money::format($supplier->paid_total) }}</strong></div>
                <div class="figure-main"><span>Reste à payer</span><strong>{{ \App\Support\Money::format($supplier->due_total) }}</strong></div>
            </div>
        </div></section></div>
        <div class="col-lg-5"><section class="card h-100"><div class="card-body">
            <h2 class="h5 mb-3">Historique</h2>
            <x-history :activities="$supplier->activities" />
        </div></section></div>
    </div>

    <h2 class="h5 mt-4 mb-3">Charges</h2>
    @include('charges.table', ['empty' => 'Aucune charge pour ce fournisseur.', 'showLot' => true])
    <div class="mt-3">{{ $charges->links() }}</div>

    <h2 class="h5 mt-4 mb-3">Paiements</h2>
    @include('payments.table', ['show' => 'charge'])
    <div class="mt-3">{{ $payments->links() }}</div>

    <x-form-modal id="supplier-edit" title="Modifier le fournisseur" :action="route('suppliers.update', $supplier)" method="PUT">
        @include('suppliers.fields', ['form' => 'supplier-edit', 'supplier' => $supplier])
    </x-form-modal>
    @if ($supplier->charges_count === 0)
        <x-form-modal id="supplier-delete" title="Supprimer ce fournisseur ?" :action="route('suppliers.destroy', $supplier)" method="DELETE" submit="Supprimer" tone="danger">
            <p class="mb-0">Il n’a aucune charge. Cette opération est définitive.</p>
        </x-form-modal>
    @endif
</x-app-layout>
