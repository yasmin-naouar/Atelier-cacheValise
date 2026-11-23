<x-app-layout title="Charges">
    <x-page-header title="Charges" subtitle="Les dépenses de fabrication de vos lots.">
        @if ($lots->isNotEmpty())
            <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#charge-create"><i class="bi bi-plus-circle me-2" aria-hidden="true"></i>Ajouter une charge</button>
        @endif
    </x-page-header>

    @if ($lots->isEmpty())
        <div class="note mb-4">Une charge est toujours rattachée à un lot. <a href="{{ route('lots.index') }}">Créer un lot</a></div>
    @endif

    <x-filters :search="$search" placeholder="Rechercher une charge, un lot, un fournisseur…" :total="$charges->total()" :states="['due' => 'À payer', 'paid' => 'Payée', 'cancelled' => 'Annulée']" :state="$state">
        <select class="form-select w-auto" name="categorie" aria-label="Filtrer par catégorie">
            <option value="">Toutes les catégories</option>
            @foreach (\App\Enums\ExpenseCategory::options() as $key => $text)
                <option value="{{ $key }}" @selected($category?->value === $key)>{{ $text }}</option>
            @endforeach
        </select>
    </x-filters>

    @include('charges.table', ['empty' => $search !== '' || $state !== '' || $category ? 'Aucune charge ne correspond à ces filtres.' : 'Aucune charge pour le moment.', 'showLot' => true])
    <div class="mt-3">{{ $charges->links() }}</div>

    @if ($lots->isNotEmpty())
        <x-form-modal id="charge-create" title="Ajouter une charge" eyebrow="Charges · Nouvelle" subtitle="Le numéro de pièce est attribué automatiquement." :action="route('charges.store')" submit="Ajouter">
            @include('charges.fields', ['form' => 'charge-create', 'charge' => null])
        </x-form-modal>
    @endif
</x-app-layout>
