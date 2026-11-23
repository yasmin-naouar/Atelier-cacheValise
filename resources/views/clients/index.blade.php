<x-app-layout title="Clients">
    <x-page-header title="Clients" subtitle="Vos clients et ce qu’ils vous doivent.">
        <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#client-create"><i class="bi bi-plus-circle me-2" aria-hidden="true"></i>Ajouter un client</button>
    </x-page-header>

    <x-filters :search="$search" placeholder="Rechercher dans les clients…" :total="$clients->total()" :states="['due' => 'Avec un solde dû']" :state="$state" all-states="Tous les clients" />

    <div class="card table-card"><div class="table-responsive">
        <table class="table">
            <thead><tr>
                <th scope="col">Nom</th><th scope="col" class="d-none d-md-table-cell">Téléphone</th><th scope="col" class="d-none d-lg-table-cell">Adresse</th>
                <th scope="col" class="text-end d-none d-md-table-cell">Facturé</th><th scope="col" class="text-end">Solde dû</th>
            </tr></thead>
            <tbody>
                @forelse ($clients as $client)
                    <tr>
                        <td class="fw-semibold"><a class="text-reset" href="{{ route('clients.show', $client) }}">{{ $client->name }}</a></td>
                        <td class="d-none d-md-table-cell text-nowrap">{{ $client->phone ?? '—' }}</td>
                        <td class="d-none d-lg-table-cell">{{ $client->address ?? '—' }}</td>
                        <td class="text-end text-nowrap d-none d-md-table-cell">{{ \App\Support\Money::format($client->sold_total) }}</td>
                        <td class="text-end text-nowrap">{{ \App\Support\Money::format($client->due_total) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-secondary py-5">{{ $search !== '' || $state !== '' ? 'Aucun client ne correspond à ces filtres.' : 'Aucun client pour le moment.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div></div>
    <div class="mt-3">{{ $clients->links() }}</div>

    <x-form-modal id="client-create" title="Ajouter un client" eyebrow="Clients · Nouveau" :action="route('clients.store')" submit="Ajouter">
        @include('clients.fields', ['form' => 'client-create', 'client' => null])
    </x-form-modal>
</x-app-layout>
