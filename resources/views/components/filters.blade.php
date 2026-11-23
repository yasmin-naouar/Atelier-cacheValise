@props(['search' => '', 'placeholder', 'total', 'states', 'state' => null, 'allStates' => 'Tous les états'])
<form method="GET" class="d-flex flex-wrap align-items-center gap-2 mb-3" role="search">
    <div class="search">
        <i class="bi bi-search" aria-hidden="true"></i>
        <input class="form-control" type="search" name="q" value="{{ $search }}" placeholder="{{ $placeholder }}" aria-label="{{ $placeholder }}">
    </div>
    <select class="form-select w-auto" name="etat" aria-label="{{ $allStates }}">
        <option value="">{{ $allStates }}</option>
        @foreach ($states as $key => $text)
            <option value="{{ $key }}" @selected($state === $key)>{{ $text }}</option>
        @endforeach
    </select>
    {{ $slot }}
    <button class="btn btn-outline-soft" type="submit">Filtrer</button>
    <x-status-pill class="ms-sm-auto">{{ $total }} {{ $total > 1 ? 'éléments' : 'élément' }}</x-status-pill>
    <a class="btn btn-outline-soft" href="{{ url()->current() }}">Réinitialiser</a>
</form>
