{{--
    Label kecil. variant: solid (merah) | soft (merah muda) | neutral | success (hijau) | info (biru)
    dot: tampilkan titik di depan teks (dipakai kolom "Keterangan").
--}}
@props(['variant' => 'soft', 'dot' => false])

<span
    {{ $attributes->class([
        'inline-flex items-center gap-1.5 rounded-md px-2.5 py-0.5 text-[11px] font-bold tracking-wide whitespace-nowrap',
        'rounded-full border px-3 py-1 text-xs font-semibold tracking-normal' => $dot,
        'bg-brand-500 text-white uppercase' => $variant === 'solid',
        'bg-brand-100 text-brand-800' => $variant === 'soft',
        'border-brand-200' => $variant === 'soft' && $dot,
        'bg-stone-100 text-stone-600' => $variant === 'neutral',
        'border-stone-200' => $variant === 'neutral' && $dot,
        'bg-emerald-100 text-emerald-700' => $variant === 'success',
        'border-emerald-200' => $variant === 'success' && $dot,
        'bg-blue-50 text-blue-700' => $variant === 'info',
        'border-blue-200' => $variant === 'info' && $dot,
        'bg-amber-100 text-amber-800' => $variant === 'warning',
        'border-amber-200' => $variant === 'warning' && $dot,
    ]) }}>
    @if ($dot)
        <span class="size-1.5 rounded-full bg-current" aria-hidden="true"></span>
    @endif
    {{ $slot }}
</span>
