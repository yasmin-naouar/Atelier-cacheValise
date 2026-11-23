@props(['situation'])
@php($share = fn (int $part, int $whole) => $whole ? intdiv($part * 100, $whole) : 0)
<h2 class="h5 mb-1">À surveiller</h2>
<p class="text-secondary small mb-4">Situation à ce jour</p>
<x-meter label="Factures en attente" value="{{ $situation['invoices_due'] }} sur {{ $situation['invoices'] }}" :percent="$share($situation['invoices_due'], $situation['invoices'])" />
<x-meter label="Lots à finaliser" value="{{ $situation['lots_open'] }} sur {{ $situation['lots'] }}" :percent="$share($situation['lots_open'], $situation['lots'])" />
<x-meter label="Factures encaissées" value="{{ $situation['collected'] === null ? '—' : $situation['collected'].' %' }}" :percent="$situation['collected'] ?? 0" />
