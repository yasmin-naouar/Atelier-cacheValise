@props(['title', 'eyebrow' => 'Atelier · Gestion', 'subtitle' => null])
<div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
    <div>
        <div class="eyebrow mb-2">{{ $eyebrow }}</div>
        <h1 class="mb-1">{{ $title }}</h1>
        @if ($subtitle)<p class="text-secondary mb-0">{{ $subtitle }}</p>@endif
    </div>
    @if ($slot->isNotEmpty())<div>{{ $slot }}</div>@endif
</div>
