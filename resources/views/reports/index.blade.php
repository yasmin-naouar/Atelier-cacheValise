@php($money = fn ($amount) => \App\Support\Money::format($amount))
<x-app-layout title="Rapports">
    <x-page-header title="Rapports d’activité" eyebrow="Atelier · Pilotage" subtitle="Les chiffres clés de votre atelier, réunis au même endroit." />
    @include('reports.period')

    <p class="text-secondary">{{ $period->label() }}</p>
    <div class="kpis mb-4">
        <div class="card"><span>Ventes facturées</span><strong>{{ $money($figures['sales']) }}</strong><small>@if ($change !== null){{ bccomp($change, '0', 1) >= 0 ? '↑' : '↓' }} {{ str_replace('.', ',', ltrim($change, '-')) }} % vs période précédente @else Factures validées @endif</small></div>
        <div class="card"><span>Coût des produits vendus</span><strong>{{ $money($figures['cost']) }}</strong><small>Coût figé à la validation</small></div>
        <div class="card"><span>Marge brute</span><strong>{{ $money($figures['margin']) }}</strong><small>Ventes moins coût des produits</small></div>
        <div class="card"><span>Charges de fabrication</span><strong>{{ $money($figures['charges']) }}</strong><small>Payé {{ $money($figures['paid']) }}</small></div>
        <div class="card"><span>Encaissé</span><strong>{{ $money($figures['received']) }}</strong><small>Règlements clients</small></div>
        <div class="card"><span>Pièces terminées</span><strong>{{ $figures['pieces'] }}</strong><small>Lots terminés dans la période</small></div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-8"><section class="card h-100"><div class="card-body">
            <h2 class="h5 mb-1">Ventes et charges</h2>
            <p class="text-secondary small">Sur 12 mois, en dinars tunisiens</p>
            <x-monthly-chart :monthly="$monthly" />
        </div></section></div>
        <div class="col-xl-4"><section class="card h-100"><div class="card-body"><x-watch :situation="$situation" /></div></section></div>
    </div>

    @foreach (\App\Reports\ReportService::REPORTS as $group => $reports)
        <h2 class="h5 mt-4 mb-3">{{ $group }}</h2>
        <div class="report-list">
            @foreach ($reports as $slug => [$title, $description])
                <a class="card" href="{{ route('reports.show', ['report' => $slug] + $period->query()) }}"><strong>{{ $title }}</strong><span>{{ $description }}</span></a>
            @endforeach
        </div>
    @endforeach
</x-app-layout>
