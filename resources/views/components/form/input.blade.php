{{-- `value` = nilai awal (mis. data saat edit); old() tetap diutamakan setelah validasi gagal. --}}
@props([
    'name',
    'label' => null,
    'type' => 'text',
    'required' => false,
    'hint' => null,
    'value' => null,
    'id' => null,
])

@php($id ??= $name)

<x-form.field :name="$name" :label="$label" :required="$required" :hint="$hint" :for="$id">
    <input type="{{ $type }}" id="{{ $id }}" name="{{ $name }}"
        @if ($type !== 'password' && $type !== 'file') value="{{ old($name, $value) }}" @endif @required($required)
        @if ($errors->has($name)) aria-invalid="true" @endif {{ $attributes->class('form-control') }}>
</x-form.field>
