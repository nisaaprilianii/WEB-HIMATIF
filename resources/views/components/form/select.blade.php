{{-- Select. $options: [value => label]. --}}
@props([
    'name',
    'label' => null,
    'options' => [],
    'placeholder' => null,
    'required' => false,
    'value' => null,
    'hint' => null,
])

@php($current = old($name, $value))

<x-form.field :name="$name" :label="$label" :required="$required" :hint="$hint">
    <div class="relative">
        <select id="{{ $name }}" name="{{ $name }}" @required($required)
            @if ($errors->has($name)) aria-invalid="true" @endif
            {{ $attributes->class(['form-control', 'appearance-none pr-10']) }}>
            @if ($placeholder)
                <option value="" disabled @selected($current === null)>{{ $placeholder }}</option>
            @endif
            @foreach ($options as $value => $text)
                <option value="{{ $value }}" @selected((string) $current === (string) $value)>{{ $text }}</option>
            @endforeach
        </select>
        <x-ui.icon name="chevron-down"
            class="pointer-events-none absolute top-1/2 right-3.5 size-4 -translate-y-1/2 text-stone-500" />
    </div>
</x-form.field>
