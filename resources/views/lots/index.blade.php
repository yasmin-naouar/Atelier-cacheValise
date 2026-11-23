@php($states = collect(\App\Enums\LotStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()]))
<x-app-layout title="Production">
    <x-page-header title="Production" subtitle="Vos lots de fabrication.">
        @if ($products->isNotEmpty())
            <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#lot-create">
                <i class="bi bi-plus-circle me-2" aria-hidden="true"></i>Créer un lot
            </button>
        @endif
    </x-page-header>

    @if ($products->isEmpty())
        <div class="note mb-4">Pour créer un lot, il faut au moins un modèle actif. <a href="{{ route('products.index') }}">Gérer les modèles</a></div>
    @endif

    <x-filters :search="$search" placeholder="Rechercher un lot ou un modèle…" :total="$lots->total()" :states="$states" :state="$status?->value" />

    <div class="card table-card">
        <div class="table-responsive">
            <table class="table">
                <thead><tr>
                    <th scope="col">N° de lot</th><th scope="col">Modèle</th><th scope="col" class="d-none d-md-table-cell">Date de production</th>
                    <th scope="col" class="text-end">Quantité</th><th scope="col" class="text-end d-none d-md-table-cell">Vendue</th><th scope="col" class="text-end d-none d-md-table-cell">Restante</th><th scope="col">État</th><th scope="col">Action</th>
                </tr></thead>
                <tbody>
                    @forelse ($lots as $lot)
                        <tr>
                            <td class="fw-semibold text-nowrap"><a class="text-reset" href="{{ route('lots.show', $lot) }}">{{ $lot->number }}</a></td>
                            <td><span class="text-nowrap">{{ $lot->product->reference }}</span><span class="d-none d-md-inline"> · {{ $lot->product->name }}</span></td>
                            <td class="d-none d-md-table-cell">{{ $lot->production_date->format('d/m/Y') }}</td>
                            <td class="text-end">{{ $lot->quantity }}</td>
                            <td class="text-end d-none d-md-table-cell">{{ $lot->soldQuantity() }}</td>
                            <td @class(['text-end d-none d-md-table-cell', 'text-danger fw-semibold' => $lot->remainingQuantity() < 0])>{{ $lot->remainingQuantity() }}</td>
                            <td><x-status-pill :tone="$lot->status->tone()">{{ $lot->status->label() }}</x-status-pill></td>
                            <td><a class="btn btn-sm btn-outline-soft" href="{{ route('lots.show', $lot) }}">Voir<span class="visually-hidden"> le lot {{ $lot->number }}</span></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-secondary py-5">{{ $search !== '' || $status ? 'Aucun lot ne correspond à ces filtres.' : 'Aucun lot pour le moment.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $lots->links() }}</div>

    @if ($products->isNotEmpty())
        <x-form-modal id="lot-create" title="Créer un lot" eyebrow="Production · Nouveau" subtitle="Le numéro du lot est attribué automatiquement." :action="route('lots.store')" submit="Créer le lot">
            @include('lots.fields', ['form' => 'lot-create', 'lot' => null])
        </x-form-modal>
    @endif
</x-app-layout>
