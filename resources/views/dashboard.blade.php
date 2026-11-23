@php($money = fn ($amount) => \App\Support\Money::format($amount))
<x-app-layout title="Vue d’ensemble" section="Espace de travail">
    <x-page-header title="Vue d’ensemble" eyebrow="Atelier · Pilotage" subtitle="Bienvenue, {{ auth()->user()->name }}." />

    <div class="kpis mb-4" style="--columns: 5">
        <a class="card" href="{{ route('cash.index') }}"><span>Solde de caisse</span><strong>{{ $money($balance) }}</strong><small>Espèces disponibles</small></a>
        <div class="card"><span>Ventes du mois</span><strong>{{ $money($figures['sales']) }}</strong><small>Marge brute {{ $money($figures['margin']) }}</small></div>
        <div class="card"><span>Charges du mois</span><strong>{{ $money($figures['charges']) }}</strong><small>{{ $figures['pieces'] }} pièces terminées</small></div>
        <a class="card" href="{{ route('sales.index', ['etat' => 'due']) }}"><span>Créances clients</span><strong>{{ $money($situation['receivable']) }}</strong><small>À encaisser à ce jour</small></a>
        <a class="card" href="{{ route('charges.index', ['etat' => 'due']) }}"><span>Dettes fournisseurs</span><strong>{{ $money($situation['payable']) }}</strong><small>À payer à ce jour</small></a>
    </div>

    <div class="row g-4">
        <div class="col-xl-8"><section class="card h-100"><div class="card-body">
            <h2 class="h5 mb-1">Ventes et charges</h2>
            <p class="text-secondary small">12 derniers mois, en dinars tunisiens</p>
            <x-monthly-chart :monthly="$monthly" />
        </div></section></div>
        <div class="col-xl-4"><section class="card h-100"><div class="card-body"><x-watch :situation="$situation" /></div></section></div>

        <div class="col-12"><section class="card"><div class="card-body">
            <h2 class="h5 mb-3">Charges du mois par catégorie</h2>
            @php($max = array_reduce($categories, fn ($m, $v) => bccomp($v, $m, 3) > 0 ? $v : $m, '0'))
            <dl class="bars mb-0">
                @foreach ($categories as $label => $amount)
                    <dt>{{ $label }}</dt><dd><div style="width: {{ bccomp($max, '0', 3) > 0 ? bcdiv(bcmul($amount, '70', 3), $max, 2) : 0 }}%"></div><span>{{ $money($amount) }}</span></dd>
                @endforeach
            </dl>
        </div></section></div>
    </div>

    <h2 class="h5 mt-4 mb-3">Dernières factures</h2>
    @include('sales.table', ['empty' => 'Aucune facture pour le moment.'])
    <h2 class="h5 mt-4 mb-3">Dernières charges</h2>
    @include('charges.table', ['empty' => 'Aucune charge pour le moment.', 'showLot' => true])
</x-app-layout>
