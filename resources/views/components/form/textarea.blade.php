@props(['name', 'label', 'value' => null, 'required' => false, 'rows' => 3, 'bag' => 'default', 'help' => null])
@php
    $id = $attributes->get('id', $name);
    $error = $errors->getBag($bag)->first($name);
@endphp
<div class="mb-3">
    <label for="{{ $id }}" class="form-label fw-medium">
        {{ Str::ucfirst($label) }}
        @if ($required)<span class="text-danger-emphasis-oc" aria-hidden="true">*</span>@endif
    </label>
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" @required($required)
        @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @elseif ($help) aria-describedby="{{ $id }}-help" @endif
        {{ $attributes->except('id')->class(['form-control', 'is-invalid' => $error]) }}>{{ old($name, $value) }}</textarea>
    @if ($error)<div id="{{ $id }}-error" class="invalid-feedback">{{ $error }}</div>@endif
    @if ($help && ! $error)<div id="{{ $id }}-help" class="form-text">{{ $help }}</div>@endif
</div>
