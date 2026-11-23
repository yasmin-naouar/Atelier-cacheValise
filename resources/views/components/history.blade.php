@props(['activities'])
<ul class="history">
    @forelse ($activities as $activity)
        <li>
            <div class="fw-semibold">{{ __("activity.{$activity->action}") }}@if (is_string($amount = $activity->details['amount'] ?? null)) · {{ \App\Support\Money::format($amount) }}@endif</div>
            <div class="text-secondary small">{{ $activity->created_at->format('d/m/Y H:i') }}@if ($activity->user) · {{ $activity->user->name }}@endif</div>
            @if ($reason = $activity->details['reason'] ?? null)<div class="small">Motif : {{ $reason }}</div>@endif
        </li>
    @empty
        <li class="text-secondary">Aucune opération.</li>
    @endforelse
</ul>
