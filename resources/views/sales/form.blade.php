@php
    $saved = $sale->exists ? $sale->lines->map(fn ($l) => [
        'lot_id' => $l->lot_id, 'quantity' => $l->quantity, 'unit_price' => \App\Support\Money::input($l->unit_price),
        'discount' => bccomp($l->discount, '0', 3) ? \App\Support\Money::input($l->discount) : '',
    ])->all() : [[]];
    $old = old('lines', $saved);
    $lines = is_array($old) && $old ? array_map(fn ($l) => is_array($l) ? array_filter($l, 'is_scalar') : [], array_values($old)) : [[]];
    $title = $sale->exists ? 'Modifier le brouillon' : 'Nouvelle facture';
@endphp
<x-app-layout :title="$title" section="Factures">
    <a class="d-inline-block mb-3" href="{{ $sale->exists ? route('sales.show', $sale) : route('sales.index') }}"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Retour</a>
    <x-page-header :title="$title" eyebrow="Factures" subtitle="Le numéro est attribué à la validation." />

    @if ($lots->isEmpty())
        <div class="note mb-4">Seul un lot terminé peut être vendu. <a href="{{ route('lots.index') }}">Voir les lots</a></div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first('lines') ?: 'Certains champs sont à corriger.' }}</div>
    @endif

    <form method="POST" action="{{ $sale->exists ? route('sales.update', $sale) : route('sales.store') }}" data-sale>
        @csrf
        @if ($sale->exists) @method('PUT') @endif
        <section class="card mb-4"><div class="card-body pb-2">
            <div class="row gx-3">
                <div class="col-md-8"><x-field name="client_id" type="select" label="Client" placeholder="Vente comptoir (sans client)" :options="$clients->pluck('name', 'id')" :value="$sale->client_id" /></div>
                <div class="col-md-4"><x-field name="sale_date" type="date" label="Date" :value="($sale->sale_date ?? now())->format('Y-m-d')" max="{{ now()->format('Y-m-d') }}" required /></div>
            </div>
            <x-field name="notes" type="textarea" label="Observations" :value="$sale->notes" maxlength="2000" rows="2" />
        </div></section>

        <section class="card mb-4"><div class="card-body">
            <h2 class="h5 mb-3">Lignes</h2>
            <div data-lines>
                @foreach ($lines as $i => $line)
                    @include('sales.line', ['i' => $i, 'line' => $line])
                @endforeach
            </div>
            <button class="btn btn-outline-soft" type="button" data-add><i class="bi bi-plus me-1" aria-hidden="true"></i>Ajouter une ligne</button>
            <div class="figures mt-4">
                <div><span>Sous-total</span><strong data-sum="subtotal">—</strong></div>
                <div><span>Remises</span><strong data-sum="discount">—</strong></div>
                <div class="figure-main"><span>Total à payer</span><strong data-sum="total">—</strong></div>
            </div>
        </div></section>
        <button class="btn btn-primary" type="submit">Enregistrer le brouillon</button>
    </form>
    <template id="sale-line">@include('sales.line', ['i' => '__i__', 'line' => []])</template>
</x-app-layout>
