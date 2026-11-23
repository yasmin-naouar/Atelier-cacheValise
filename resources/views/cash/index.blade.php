@php($filtered = $type || $search !== '' || $period->from || $period->to)
<x-app-layout title="Caisse unique">
    <x-page-header title="Caisse unique" subtitle="Les espèces réellement disponibles.">
        <a class="btn btn-outline-soft" href="{{ route('reports.show', ['report' => 'caisse'] + $period->query()) }}">Exporter</a>
        <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#cash-create"><i class="bi bi-plus-circle me-2" aria-hidden="true"></i>Ajouter un mouvement</button>
    </x-page-header>

    <div class="figures mb-4"><div class="figure-main"><span>Solde de caisse aujourd’hui</span><strong class="fs-3">{{ \App\Support\Money::format($balance) }}</strong></div></div>

    <form method="GET" class="d-flex flex-wrap align-items-center gap-2 mb-3" role="search">
        <div class="search"><i class="bi bi-search" aria-hidden="true"></i><input class="form-control" type="search" name="q" value="{{ $search }}" placeholder="Rechercher un libellé…" aria-label="Rechercher un libellé"></div>
        <select class="form-select w-auto" name="type" aria-label="Type de mouvement">
            <option value="">Tous les types</option>
            @foreach (\App\Enums\CashMovementType::options() as $key => $text)<option value="{{ $key }}" @selected($type?->value === $key)>{{ $text }}</option>@endforeach
        </select>
        <x-period :period="$period" />
        <button class="btn btn-outline-soft" type="submit">Filtrer</button>
        <a class="btn btn-outline-soft" href="{{ url()->current() }}">Réinitialiser</a>
    </form>

    @if ($period->from || $period->to)
        <div class="figures mb-3">
            <div><span>Solde au début</span><strong>{{ \App\Support\Money::format($summary['opening']) }}</strong></div>
            <div><span>Entrées de la période</span><strong>{{ \App\Support\Money::format($summary['in']) }}</strong></div>
            <div><span>Sorties de la période</span><strong>{{ \App\Support\Money::format($summary['out']) }}</strong></div>
            <div class="figure-main"><span>Solde à la fin</span><strong>{{ \App\Support\Money::format($summary['closing']) }}</strong></div>
        </div>
    @endif

    <div class="card table-card"><div class="table-responsive">
        <table class="table">
            <thead><tr>
                <th scope="col">Date</th><th scope="col">Libellé</th><th scope="col" class="d-none d-lg-table-cell">Type</th>
                <th scope="col" class="text-end">Entrée</th><th scope="col" class="text-end">Sortie</th><th scope="col" class="text-end d-none d-md-table-cell">Solde</th><th scope="col">Action</th>
            </tr></thead>
            <tbody>
                @forelse ($movements as $movement)
                    <tr>
                        <td>{{ $movement->movement_date->format('d/m/Y') }}</td>
                        <td>
                            @if ($movement->source instanceof \App\Models\Payment)<a class="text-reset" href="{{ $movement->source->payableUrl() }}">{{ $movement->label }}</a>@else{{ $movement->label }}@endif
                            @if ($movement->reversal)<x-status-pill tone="red" class="ms-1">Annulé</x-status-pill>@endif
                            @if ($movement->notes)<div class="small text-secondary">{{ $movement->notes }}</div>@endif
                        </td>
                        <td class="d-none d-lg-table-cell text-nowrap">{{ $movement->type->label() }}</td>
                        <td class="text-end text-nowrap">{{ $movement->isIn() ? \App\Support\Money::format($movement->amount) : '' }}</td>
                        <td class="text-end text-nowrap">{{ $movement->isIn() ? '' : \App\Support\Money::format($movement->amount) }}</td>
                        <td @class(['text-end text-nowrap d-none d-md-table-cell fw-semibold', 'text-danger' => bccomp($movement->running_balance, '0', 3) < 0])>{{ \App\Support\Money::format($movement->running_balance) }}</td>
                        <td>@if ($movement->canBeCancelled())<button class="btn btn-sm btn-outline-soft" type="button" data-bs-toggle="modal" data-bs-target="#cash-{{ $movement->id }}">Annuler</button>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-secondary py-5">{{ $filtered ? 'Aucun mouvement ne correspond à ces filtres.' : 'Aucun mouvement. Commencez par le solde initial.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div></div>
    <div class="mt-3">{{ $movements->links() }}</div>

    <x-form-modal id="cash-create" title="Ajouter un mouvement de caisse" eyebrow="Caisse · Nouveau" subtitle="Les règlements et les paiements s’ajoutent tout seuls au journal." :action="route('cash.store')" submit="Ajouter">
        <input type="hidden" name="idempotency_key" value="{{ \Illuminate\Support\Str::uuid() }}">
        <x-field form="cash-create" name="label" label="Libellé" placeholder="Saisir le libellé" required maxlength="150" />
        <div class="row gx-3">
            <div class="col-sm-6"><x-field form="cash-create" name="type" type="select" label="Type de mouvement" placeholder="Choisir un type" :options="\App\Enums\CashMovementType::options(manualOnly: true)" required data-switch /></div>
            <div class="col-sm-6"><x-field form="cash-create" name="amount" label="Montant (DT)" placeholder="Ex. 189,000" required inputmode="decimal" autocomplete="off" /></div>
            <div class="col-sm-6"><x-field form="cash-create" name="movement_date" type="date" label="Date" :value="now()->format('Y-m-d')" max="{{ now()->format('Y-m-d') }}" required /></div>
        </div>
        <fieldset data-when="correction">
            <x-field form="cash-create" name="direction" type="select" label="Sens de la correction" placeholder="Choisir" :options="['in' => 'Entrée (il y a plus d’espèces que prévu)', 'out' => 'Sortie (il manque des espèces)']" required />
            <x-field form="cash-create" name="notes" type="textarea" label="Justification" placeholder="Expliquez l’écart constaté" required minlength="3" maxlength="500" />
        </fieldset>
    </x-form-modal>
    @foreach ($movements->getCollection()->filter->canBeCancelled() as $movement)
        <x-form-modal id="cash-{{ $movement->id }}" title="Annuler « {{ $movement->label }} »" subtitle="Le mouvement reste dans le journal, avec une contre-écriture." :action="route('cash.cancel', $movement)" submit="Annuler le mouvement" tone="danger">
            <x-field form="cash-{{ $movement->id }}" name="reason" type="textarea" label="Motif" required minlength="3" maxlength="500" />
        </x-form-modal>
    @endforeach
</x-app-layout>
