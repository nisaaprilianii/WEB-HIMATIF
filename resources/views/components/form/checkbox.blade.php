@props(['name', 'label', 'checked' => false, 'value' => '1'])

<label class="inline-flex cursor-pointer items-center gap-2 text-sm text-stone-700">
    <input type="checkbox" name="{{ $name }}" value="{{ $value }}" @checked(old($name, $checked))
        {{ $attributes->class('size-4 rounded border-stone-300 accent-brand-800') }}>
    {{ $label }}
</label>
