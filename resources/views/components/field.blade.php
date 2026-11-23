{{-- `form` names the form when a page holds several: old input and errors go only to the one that was sent. --}}
@props(['name', 'label', 'type' => 'text', 'value' => null, 'bag' => 'default', 'help' => null, 'form' => null, 'options' => null, 'placeholder' => null])
@php
    $id = $form ? "$form-$name" : $name;
    $sent = ! $form || old('_form') === $form;
    $message = $sent ? $errors->getBag($bag)->first($name) : null;
    $current = $sent ? old($name, $value) : $value;
    $current = is_array($current) ? null : $current;
    $describedBy = trim(($help ? "$id-help " : '').($message ? "$id-error" : ''));
    $aria = array_filter(['aria-invalid' => $message ? 'true' : null, 'aria-describedby' => $describedBy ?: null]);
    $required = $attributes->has('required');
@endphp
<div class="mb-3">
    <label for="{{ $id }}" class="form-label">{{ $label }}@unless ($required)<span class="text-secondary fw-normal"> (facultatif)</span>@endunless</label>
    @if ($type === 'select')
        <select id="{{ $id }}" name="{{ $name }}" {{ $attributes->merge($aria)->class(['form-select', 'is-invalid' => $message]) }}>
            @if ($placeholder)<option value="">{{ $placeholder }}</option>@endif
            @foreach ($options ?? [] as $key => $text)
                <option value="{{ $key }}" @selected((string) $current === (string) $key)>{{ $text }}</option>
            @endforeach
        </select>
    @elseif ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" placeholder="{{ $placeholder }}" {{ $attributes->merge($aria + ['rows' => 3])->class(['form-control', 'is-invalid' => $message]) }}>{{ $current }}</textarea>
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" @if ($type !== 'password') value="{{ $current }}" @endif
            @if ($placeholder) placeholder="{{ $placeholder }}" @endif
            {{ $attributes->merge($aria)->class(['form-control', 'is-invalid' => $message]) }}>
    @endif
    @if ($help)<div id="{{ $id }}-help" class="form-text">{{ $help }}</div>@endif
    @if ($message)<div id="{{ $id }}-error" class="invalid-feedback">{{ $message }}</div>@endif
</div>
