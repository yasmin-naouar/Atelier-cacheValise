<form method="GET" class="d-flex flex-wrap align-items-center gap-2 mb-4">
    <x-period :period="$period" />
    <button class="btn btn-outline-soft" type="submit">Afficher</button>
    @foreach (['Ce mois' => \App\Support\Period::month(now()), 'Mois dernier' => \App\Support\Period::month(now()->subMonthNoOverflow()), 'Cette année' => \App\Support\Period::year(now()), 'Tout' => new \App\Support\Period] as $name => $preset)
        <a @class(['btn btn-sm btn-outline-soft', 'active' => $preset == $period]) href="{{ url()->current() }}?{{ http_build_query($preset->query()) }}">{{ $name }}</a>
    @endforeach
</form>
