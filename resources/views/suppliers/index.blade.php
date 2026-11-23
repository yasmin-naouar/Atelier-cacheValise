<x-app-layout title="Fournisseurs">
    <x-page-header title="Fournisseurs" subtitle="Les partenaires et prestataires de votre atelier.">
        <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#supplier-create"><i class="bi bi-plus-circle me-2" aria-hidden="true"></i>Ajouter un fournisseur</button>
    </x-page-header>

    <x-filters :search="$search" placeholder="Rechercher dans les fournisseurs…" :total="$suppliers->total()" :states="\App\Enums\ExpenseCategory::options()" :state="$type?->value" all-states="Tous les types" />

    <div class="card table-card"><div class="table-responsive">
        <table class="table">
            <thead><tr>
                <th scope="col">Nom du fournisseur</th><th scope="col">Type</th><th scope="col" class="d-none d-md-table-cell">Contact</th>
                <th scope="col" class="d-none d-md-table-cell">Téléphone</th><th scope="col" class="d-none d-lg-table-cell">Ville</th>
                <th scope="col" class="text-end">Reste à payer</th>
            </tr></thead>
            <tbody>
                @forelse ($suppliers as $supplier)
                    <tr>
                        <td class="fw-semibold"><a class="text-reset" href="{{ route('suppliers.show', $supplier) }}">{{ $supplier->name }}</a></td>
                        <td>{{ $supplier->type->label() }}</td>
                        <td class="d-none d-md-table-cell">{{ $supplier->contact ?? '—' }}</td>
                        <td class="d-none d-md-table-cell text-nowrap">{{ $supplier->phone ?? '—' }}</td>
                        <td class="d-none d-lg-table-cell">{{ $supplier->city ?? '—' }}</td>
                        <td class="text-end text-nowrap">{{ \App\Support\Money::format($supplier->due_total) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-secondary py-5">{{ $search !== '' || $type ? 'Aucun fournisseur ne correspond à ces filtres.' : 'Aucun fournisseur pour le moment.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div></div>
    <div class="mt-3">{{ $suppliers->links() }}</div>

    <x-form-modal id="supplier-create" title="Ajouter un fournisseur" eyebrow="Fournisseurs · Nouveau" :action="route('suppliers.store')" submit="Ajouter">
        @include('suppliers.fields', ['form' => 'supplier-create', 'supplier' => null])
    </x-form-modal>
</x-app-layout>
