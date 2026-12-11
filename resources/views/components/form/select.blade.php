@props([
    'name',
    'label',
    'options' => [],
    'value' => null,
    'required' => false,
    'placeholder' => null,
    'bag' => 'default',
])
{{-- Lista de opções padrão: $options no formato [valor => rótulo] --}}
@php
    $id = $attributes->get('id', $name);
    $error = $errors->getBag($bag)->first($name);
    $selected = (string) old($name, $value instanceof \BackedEnum ? $value->value : $value);
@endphp
<div class="mb-3">
    <label for="{{ $id }}" class="form-label fw-medium">
        {{ Str::ucfirst($label) }}
        @if ($required)<span class="text-danger-emphasis-oc" aria-hidden="true">*</span>@endif
    </label>
    <select id="{{ $id }}" name="{{ $name }}" @required($required)
        @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
        {{ $attributes->except('id')->class(['form-select', 'is-invalid' => $error]) }}>
        @if ($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($selected === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>
    @if ($error)<div id="{{ $id }}-error" class="invalid-feedback">{{ $error }}</div>@endif
</div>
