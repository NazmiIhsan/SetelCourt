{{-- Labelled Bootstrap input with its validation message. --}}
@props(['name', 'label', 'id' => null, 'value' => null, 'type' => 'text', 'errorKey' => null, 'bag' => 'default'])
@php
    $id ??= $name;
    $error = $errors->getBag($bag)->first($errorKey ?? $name);
@endphp
<label for="{{ $id }}" class="form-label mb-1">{{ $label }}</label>
<input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ $value }}" {{ $attributes->class(['form-control', 'form-control-sm', 'is-invalid' => $error]) }}>
@if ($error)<div class="invalid-feedback">{{ $error }}</div>@endif
