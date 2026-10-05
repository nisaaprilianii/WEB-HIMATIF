{{-- Foto bulat; ikon orang bila belum ada foto. size: sm (tabel) | lg (halaman detail) --}}
@props(['src' => null, 'alt' => '', 'size' => 'sm'])

<span
    {{ $attributes->class([
        'flex shrink-0 items-center justify-center overflow-hidden rounded-full border-brand-800 bg-brand-50 text-brand-800',
        'size-10 border-2' => $size === 'sm',
        'size-24 border-4' => $size === 'lg',
    ]) }}>
    @if ($src)
        <img src="{{ $src }}" alt="{{ $alt }}" class="size-full object-cover" loading="lazy">
    @else
        <x-ui.icon name="user" :class="$size === 'lg' ? 'size-12' : 'size-5'" />
    @endif
</span>
