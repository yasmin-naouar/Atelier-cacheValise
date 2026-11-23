@props(['label', 'value', 'percent'])
<div class="mb-4">
    <div class="d-flex justify-content-between gap-2 mb-2"><span class="fw-semibold">{{ $label }}</span><span class="text-secondary">{{ $value }}</span></div>
    <div class="meter" aria-hidden="true"><div style="width: {{ max(0, min(100, $percent)) }}%"></div></div>
</div>
