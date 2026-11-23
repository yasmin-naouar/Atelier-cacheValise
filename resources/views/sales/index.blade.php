<x-app-layout title="Factures">
    <x-page-header title="Factures" subtitle="Émettez et suivez vos ventes.">
        <a class="btn btn-primary" href="{{ route('sales.create') }}"><i class="bi bi-plus-circle me-2" aria-hidden="true"></i>Ajouter une facture</a>
    </x-page-header>
    <x-filters :search="$search" placeholder="Rechercher une facture ou un client…" :total="$sales->total()" :states="['draft' => 'Brouillon', 'due' => 'À régler', 'paid' => 'Réglée', 'cancelled' => 'Annulée']" :state="$state" />
    @include('sales.table', ['empty' => $search !== '' || $state !== '' ? 'Aucune facture ne correspond à ces filtres.' : 'Aucune facture pour le moment.'])
    <div class="mt-3">{{ $sales->links() }}</div>
</x-app-layout>
