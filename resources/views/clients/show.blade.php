<x-app-layout :title="$client->name" section="Clients">
    <a class="d-inline-block mb-3" href="{{ route('clients.index') }}"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Tous les clients</a>
    <x-page-header :title="$client->name" eyebrow="Client">
        <div class="d-flex flex-wrap gap-2">
            @if ($client->sales_count === 0)
                <button class="btn btn-outline-soft" type="button" data-bs-toggle="modal" data-bs-target="#client-delete">Supprimer</button>
            @endif
            <button class="btn btn-outline-soft" type="button" data-bs-toggle="modal" data-bs-target="#client-edit">Modifier</button>
            <a class="btn btn-primary" href="{{ route('sales.create', ['client' => $client->id]) }}">Nouvelle facture</a>
        </div>
    </x-page-header>

    <div class="row g-4">
        <div class="col-lg-7"><section class="card h-100"><div class="card-body">
            <h2 class="h5 mb-3">Informations</h2>
            <dl class="facts mb-4">
                <dt>Téléphone</dt><dd>{{ $client->phone ?? '—' }}</dd>
                <dt>E-mail</dt><dd>{{ $client->email ?? '—' }}</dd>
                <dt>Adresse</dt><dd>{{ $client->address ?? '—' }}</dd>
            </dl>
            <div class="figures">
                <div><span>Facturé</span><strong>{{ \App\Support\Money::format($client->sold_total) }}</strong></div>
                <div><span>Réglé</span><strong>{{ \App\Support\Money::format($client->paid_total) }}</strong></div>
                <div class="figure-main"><span>Solde dû</span><strong>{{ \App\Support\Money::format($client->due_total) }}</strong></div>
            </div>
        </div></section></div>
        <div class="col-lg-5"><section class="card h-100"><div class="card-body">
            <h2 class="h5 mb-3">Historique</h2>
            <x-history :activities="$client->activities" />
        </div></section></div>
    </div>

    <h2 class="h5 mt-4 mb-3">Factures</h2>
    @include('sales.table', ['empty' => 'Aucune facture pour ce client.'])
    <div class="mt-3">{{ $sales->links() }}</div>

    <h2 class="h5 mt-4 mb-3">Règlements</h2>
    @include('payments.table', ['show' => 'sale'])
    <div class="mt-3">{{ $payments->links() }}</div>

    <x-form-modal id="client-edit" title="Modifier le client" :action="route('clients.update', $client)" method="PUT">
        @include('clients.fields', ['form' => 'client-edit', 'client' => $client])
    </x-form-modal>
    @if ($client->sales_count === 0)
        <x-form-modal id="client-delete" title="Supprimer ce client ?" :action="route('clients.destroy', $client)" method="DELETE" submit="Supprimer" tone="danger">
            <p class="mb-0">Il n’a aucune facture. Cette opération est définitive.</p>
        </x-form-modal>
    @endif
</x-app-layout>
