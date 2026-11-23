<x-app-layout title="Règlements">
    <x-page-header title="Règlements" subtitle="Les encaissements clients et les paiements de charges." />
    <form method="GET" class="d-flex flex-wrap align-items-center gap-2 mb-3" role="search">
        <select class="form-select w-auto" name="type" aria-label="Type de règlement">
            <option value="">Clients</option>
            <option value="fournisseurs" @selected($suppliers)>Fournisseurs</option>
        </select>
        <select class="form-select w-auto" name="mode" aria-label="Mode de paiement">
            <option value="">Tous les modes</option>
            @foreach (\App\Enums\PaymentMethod::options() as $key => $text)<option value="{{ $key }}" @selected($method?->value === $key)>{{ $text }}</option>@endforeach
        </select>
        <x-period :period="$period" />
        <button class="btn btn-outline-soft" type="submit">Filtrer</button>
        <a class="btn btn-outline-soft" href="{{ url()->current() }}">Réinitialiser</a>
    </form>
    <div class="figures mb-4"><div class="figure-main"><span>{{ $suppliers ? 'Total payé' : 'Total encaissé' }} (hors annulés)</span><strong class="fs-4">{{ \App\Support\Money::format($total) }}</strong></div></div>
    @include('payments.table', ['show' => $suppliers ? 'charge' : 'sale'])
    <div class="mt-3">{{ $payments->links() }}</div>
    <div class="note mt-3">Un règlement s’enregistre depuis la facture ou la charge concernée.</div>
</x-app-layout>
