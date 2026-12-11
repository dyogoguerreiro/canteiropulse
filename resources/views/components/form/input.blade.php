@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'required' => false,
    'bag' => 'default',
    'help' => null,
])
{{-- Campo de formulário padrão: rótulo, obrigatório sinalizado e erro junto ao campo (ERS 10.3) --}}
@php
    $id = $attributes->get('id', $name);
    $error = $errors->getBag($bag)->first($name);
    $isPassword = $type === 'password';
@endphp
<div class="mb-3">
    <label for="{{ $id }}" class="form-label fw-medium">
        {{ Str::ucfirst($label) }}
        @if ($required)<span class="text-danger-emphasis-oc" aria-hidden="true">*</span>@endif
    </label>
    <div class="@if ($isPassword) input-group has-validation @endif">
        <input
            type="{{ $type }}"
            id="{{ $id }}"
            name="{{ $name }}"
            @unless ($isPassword) value="{{ old($name, $value) }}" @endunless
            @required($required)
            @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @elseif ($help) aria-describedby="{{ $id }}-help" @endif
            {{ $attributes->except('id')->class(['form-control', 'is-invalid' => $error]) }}
        >
        @if ($isPassword)
            <button type="button" class="btn btn-outline-secondary" data-oc-toggle="password" data-target="{{ $id }}" aria-pressed="false" aria-label="{{ __('app.show_password') }}">
                <i class="bi bi-eye" aria-hidden="true"></i>
            </button>
        @endif
        @if ($error)
            <div id="{{ $id }}-error" class="invalid-feedback">{{ $error }}</div>
        @endif
    </div>
    @if ($help && ! $error)
        <div id="{{ $id }}-help" class="form-text">{{ $help }}</div>
    @endif
</div>
