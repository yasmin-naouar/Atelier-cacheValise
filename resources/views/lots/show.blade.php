@php($status = $lot->status)
@php($open = $status !== \App\Enums\LotStatus::Cancelled)
<x-app-layout :title="$lot->number" section="Production">
    <a class="d-inline-block mb-3" href="{{ route('lots.index') }}"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Tous les lots</a>
    <x-page-header :title="$lot->number" eyebrow="Production · Lot" subtitle="{{ $lot->product->reference }} · {{ $lot->product->name }}">
        @if ($open)
            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-outline-soft" type="button" data-bs-toggle="modal" data-bs-target="#lot-cancel">Annuler le lot</button>
                @if ($status === \App\Enums\LotStatus::Finished)
                    <form method="POST" action="{{ route('lots.reopen', $lot) }}">@csrf<button class="btn btn-outline-soft" type="submit">Remettre en préparation</button></form>
                @endif
                <button class="btn btn-outline-soft" type="button" data-bs-toggle="modal" data-bs-target="#lot-edit">Modifier</button>
                @if ($status === \App\Enums\LotStatus::Preparation)
                    <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#lot-finish">Terminer le lot</button>
                @endif
            </div>
        @endif
    </x-page-header>

    <div class="row g-4">
        <div class="col-lg-7">
            <section class="card h-100"><div class="card-body">
                <h2 class="h5 mb-3">Informations</h2>
                <dl class="facts">
                    <dt>État</dt><dd><x-status-pill :tone="$status->tone()">{{ $status->label() }}</x-status-pill></dd>
                    <dt>Quantité produite</dt><dd>{{ $lot->quantity }} unités</dd>
                    <dt>Quantité vendue</dt><dd>{{ $lot->soldQuantity() }} unités</dd>
                    <dt>Quantité restante</dt><dd @class(['text-danger fw-semibold' => $lot->remainingQuantity() < 0])>{{ $lot->remainingQuantity() }} unités</dd>
                    <dt>Date de production</dt><dd>{{ $lot->production_date->format('d/m/Y') }}</dd>
                    <dt>Début</dt><dd>{{ $lot->started_at?->format('d/m/Y') ?? '—' }}</dd>
                    <dt>Fin</dt><dd>{{ $lot->finished_at?->format('d/m/Y') ?? '—' }}</dd>
                    <dt>Prix conseillé</dt><dd>{{ \App\Support\Money::format($lot->product->suggested_price) }}</dd>
                    <dt>Observations</dt><dd class="pre-line">{{ $lot->notes ?? '—' }}</dd>
                </dl>
                
            </div></section>
        </div>
        <div class="col-lg-5">
            <section class="card h-100"><div class="card-body">
                <h2 class="h5 mb-3">Historique</h2>
                <x-history :activities="$lot->activities" />
            </div></section>
        </div>
    </div>

    <section class="card mt-4"><div class="card-body">
        <h2 class="h5 mb-3">Coût de revient</h2>
        <div class="figures">
            @foreach (\App\Enums\ExpenseCategory::cases() as $category)
                <div><span>{{ $category->label() }}</span><strong>{{ \App\Support\Money::format($cost['categories'][$category->value]) }}</strong></div>
            @endforeach
            <div class="figure-main"><span>Coût total</span><strong>{{ \App\Support\Money::format($cost['total']) }}</strong></div>
            <div class="figure-main"><span>Coût unitaire</span><strong>{{ \App\Support\Money::format($cost['unit']) }}</strong></div>
        </div>
    </div></section>

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-4 mb-3">
        <h2 class="h5 mb-0">Charges du lot</h2>
        @if ($open)
            <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#charge-create"><i class="bi bi-plus-circle me-2" aria-hidden="true"></i>Ajouter une charge</button>
        @endif
    </div>
    @include('charges.table', ['empty' => 'Aucune charge pour ce lot.', 'showLot' => false])

    @if ($open)
        <x-form-modal id="charge-create" title="Ajouter une charge" eyebrow="{{ $lot->number }} · Nouvelle charge" :action="route('charges.store')" submit="Ajouter">
            @include('charges.fields', ['form' => 'charge-create', 'charge' => null, 'lots' => collect([$lot]), 'lot' => $lot])
        </x-form-modal>
        <x-form-modal id="lot-edit" title="Modifier {{ $lot->number }}" eyebrow="Production · Modification" :action="route('lots.update', $lot)" method="PUT">
            @include('lots.fields', ['form' => 'lot-edit', 'lot' => $lot])
        </x-form-modal>
        <x-form-modal id="lot-cancel" title="Annuler {{ $lot->number }}" subtitle="Cette opération est définitive. Le lot reste visible dans l’historique." :action="route('lots.cancel', $lot)" submit="Annuler définitivement le lot" tone="danger">
            <x-field form="lot-cancel" name="reason" type="textarea" label="Motif" required minlength="3" maxlength="500" />
        </x-form-modal>
        @if ($status === \App\Enums\LotStatus::Preparation)
            <x-form-modal id="lot-finish" title="Terminer {{ $lot->number }}" :action="route('lots.finish', $lot)" submit="Terminer le lot">
                <x-field form="lot-finish" name="finished_at" type="date" label="Date de fin" :value="now()->format('Y-m-d')" required max="{{ now()->format('Y-m-d') }}" />
            </x-form-modal>
        @endif
    @endif
</x-app-layout>
