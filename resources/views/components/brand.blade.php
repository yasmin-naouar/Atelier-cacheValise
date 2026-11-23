@props(['href' => null])
@php($tag = $href ? 'a' : 'div')
<{{ $tag }} class="brand" @if ($href) href="{{ $href }}" @endif>
    <span class="brand-mark"><i class="bi bi-bag" aria-hidden="true"></i></span>
    <span>
        <span class="brand-name">valise atelier</span>
        <span class="brand-tag">Gestion de production</span>
    </span>
</{{ $tag }}>
