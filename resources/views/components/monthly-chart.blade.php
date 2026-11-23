@props(['monthly'])
@php($chart = ['labels' => array_column($monthly, 'label'), 'series' => [
    ['label' => 'Ventes', 'color' => '#0e8268', 'values' => array_column($monthly, 'sales')],
    ['label' => 'Charges', 'color' => '#d07a2a', 'values' => array_column($monthly, 'charges')],
]])
<div class="chart"><canvas data-chart="{{ json_encode($chart) }}" role="img" aria-label="Ventes et charges par mois. Les valeurs sont dans le tableau ci-dessous."></canvas></div>
<details class="mt-2">
    <summary class="small text-secondary">Voir les valeurs</summary>
    <div class="table-responsive"><table class="table table-sm small mt-2 mb-0">
        <thead><tr><th scope="col">Mois</th><th scope="col" class="text-end">Ventes</th><th scope="col" class="text-end">Charges</th></tr></thead>
        <tbody>@foreach ($monthly as $row)<tr><td>{{ $row['label'] }}</td><td class="text-end">{{ \App\Support\Money::format($row['sales']) }}</td><td class="text-end">{{ \App\Support\Money::format($row['charges']) }}</td></tr>@endforeach</tbody>
    </table></div>
</details>
@once @vite('resources/js/charts.js') @endonce
