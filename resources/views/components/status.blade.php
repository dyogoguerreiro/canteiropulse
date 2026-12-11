@props(['value'])
{{-- Etiqueta de situação/prioridade: cor + texto (nunca só a cor, WCAG 1.4.1) --}}
<span {{ $attributes->class(['oc-status', 'oc-status--'.$value->tone()]) }}>{{ $value->label() }}</span>
