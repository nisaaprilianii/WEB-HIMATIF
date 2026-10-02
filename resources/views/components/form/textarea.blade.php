@props(['name', 'label' => null, 'required' => false, 'rows' => 6, 'hint' => null, 'value' => null])

<x-form.field :name="$name" :label="$label" :required="$required" :hint="$hint">
    <textarea id="{{ $name }}" name="{{ $name }}" rows="{{ $rows }}" @required($required)
        @if ($errors->has($name)) aria-invalid="true" @endif {{ $attributes->class(['form-control', 'resize-y']) }}>{{ old($name, $value) }}</textarea>
</x-form.field>
