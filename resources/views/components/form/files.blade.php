@props(['name' => 'files', 'label', 'bag' => 'default', 'accept' => 'image/jpeg,image/png,image/webp,application/pdf'])
{{-- Envio de arquivos: até 5 por vez, JPG/PNG/WEBP/PDF de até 10 MB (RN-053) --}}
@php
    $errorBag = $errors->getBag($bag);
    $error = $errorBag->first($name) ?: collect($errorBag->get($name.'.*'))->flatten()->first();
@endphp
<div class="mb-3">
    <label for="{{ $name }}" class="form-label fw-medium">{{ Str::ucfirst($label) }}</label>
    <input type="file" id="{{ $name }}" name="{{ $name }}[]" multiple accept="{{ $accept }}"
        aria-describedby="{{ $name }}-help" @class(['form-control', 'is-invalid' => $error])>
    @if ($error)<div class="invalid-feedback">{{ $error }}</div>@endif
    <div id="{{ $name }}-help" class="form-text">{{ __('attachments.help') }}</div>
</div>
