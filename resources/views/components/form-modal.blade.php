{{-- A form in a modal. It reopens by itself when its validation fails. --}}
@props(['id', 'title', 'action', 'method' => 'POST', 'eyebrow' => null, 'subtitle' => null, 'submit' => 'Enregistrer', 'tone' => 'primary'])
<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}-title" aria-hidden="true"
    @if ($errors->any() && old('_form') === $id) data-autoshow @endif>
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <form class="modal-content" method="POST" action="{{ $action }}">
            @csrf
            @if ($method !== 'POST') @method($method) @endif
            <input type="hidden" name="_form" value="{{ $id }}">
            <div class="modal-header">
                <div>
                    @if ($eyebrow)<div class="eyebrow mb-1">{{ $eyebrow }}</div>@endif
                    <h2 class="h4 mb-1" id="{{ $id }}-title">{{ $title }}</h2>
                    @if ($subtitle)<p class="text-secondary small mb-0">{{ $subtitle }}</p>@endif
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">{{ $slot }}</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-soft" data-bs-dismiss="modal">Fermer</button>
                <button type="submit" class="btn btn-{{ $tone }}"><i class="bi bi-check2 me-1" aria-hidden="true"></i>{{ $submit }}</button>
            </div>
        </form>
    </div>
</div>
