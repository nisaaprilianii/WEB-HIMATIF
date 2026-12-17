{{-- Kartu angka di dashboard. tone: red | blue | green | purple | yellow --}}
@props(['label', 'value' => null, 'icon', 'tone' => 'red'])

@php
    $tones = [
        'red' => ['card' => 'border-red-200 bg-red-50', 'icon' => 'bg-red-500'],
        'blue' => ['card' => 'border-blue-200 bg-blue-50', 'icon' => 'bg-blue-500'],
        'green' => ['card' => 'border-emerald-200 bg-emerald-50', 'icon' => 'bg-emerald-500'],
        'purple' => ['card' => 'border-fuchsia-200 bg-fuchsia-50', 'icon' => 'bg-fuchsia-500'],
        'yellow' => ['card' => 'border-amber-200 bg-amber-50', 'icon' => 'bg-amber-400'],
    ][$tone];
@endphp

<div {{ $attributes->class(['rounded-2xl border p-4 sm:p-5', $tones['card']]) }}>
    <div class="flex flex-col items-start gap-3 sm:flex-row sm:items-center">
        <span
            class="flex size-10 shrink-0 items-center justify-center rounded-xl text-white sm:size-12 {{ $tones['icon'] }}">
            <x-ui.icon :name="$icon" class="size-6" />
        </span>
        <span class="min-w-0 text-sm leading-tight font-bold text-stone-900">{{ $label }}</span>
    </div>
    <p class="mt-4 text-4xl font-extrabold tracking-tight text-stone-900">
        {{ $value === null ? '–' : (is_numeric($value) ? number_format((float) $value, 0, ',', '.') : $value) }}
    </p>
</div>
