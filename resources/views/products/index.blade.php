<x-app-layout title="Modèles">
    <x-page-header title="Modèles" subtitle="Les cache-valises que vous fabriquez.">
        <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#product-create">
            <i class="bi bi-plus-circle me-2" aria-hidden="true"></i>Ajouter un modèle
        </button>
    </x-page-header>

    <x-filters :search="$search" placeholder="Rechercher dans les modèles…" :total="$products->total()" :states="['actif' => 'Actif', 'inactif' => 'Inactif']" :state="$state" />

    <div class="card table-card">
        <div class="table-responsive">
            <table class="table">
                <thead><tr>
                    <th scope="col">Référence</th><th scope="col">Désignation</th><th scope="col">Dimensions</th>
                    <th scope="col" class="text-end">Prix conseillé</th><th scope="col" class="text-end">Lots</th>
                    <th scope="col">État</th><th scope="col">Actions</th>
                </tr></thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr>
                            <td class="fw-semibold">{{ $product->reference }}</td>
                            <td>{{ $product->name }}</td>
                            <td>{{ $product->dimensions ?? '—' }}</td>
                            <td class="text-end text-nowrap">{{ \App\Support\Money::format($product->suggested_price) }}</td>
                            <td class="text-end">{{ $product->lots_count }}</td>
                            <td><x-status-pill :tone="$product->is_active ? 'green' : 'grey'">{{ $product->is_active ? 'Actif' : 'Inactif' }}</x-status-pill></td>
                            <td>
                                <div class="d-flex gap-2">
                                    <button class="btn btn-sm btn-outline-soft" type="button" data-bs-toggle="modal" data-bs-target="#product-{{ $product->id }}" aria-label="Modifier {{ $product->reference }}"><i class="bi bi-pencil" aria-hidden="true"></i></button>
                                    <form method="POST" action="{{ route('products.set-active', $product) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="is_active" value="{{ $product->is_active ? 0 : 1 }}">
                                        <button class="btn btn-sm btn-outline-soft" type="submit">{{ $product->is_active ? 'Désactiver' : 'Activer' }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-secondary py-5">{{ $search !== '' || $state !== '' ? 'Aucun modèle ne correspond à ces filtres.' : 'Aucun modèle. Ajoutez le premier pour pouvoir créer un lot.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $products->links() }}</div>

    <x-form-modal id="product-create" title="Ajouter un modèle" eyebrow="Modèles · Nouveau" :action="route('products.store')" submit="Ajouter">
        @include('products.fields', ['form' => 'product-create', 'product' => null])
    </x-form-modal>
    @foreach ($products as $product)
        <x-form-modal id="product-{{ $product->id }}" title="Modifier {{ $product->reference }}" eyebrow="Modèles · Modification" :action="route('products.update', $product)" method="PUT">
            @include('products.fields', ['form' => "product-{$product->id}", 'product' => $product])
        </x-form-modal>
    @endforeach
</x-app-layout>
