{{-- Judul halaman admin + tombol aksi (slot). --}}
@props(['title', 'subtitle' => null, 'back' => null])

<div class="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
    <div>
        @if ($back)
            <a href="{{ $back }}"
                class="mb-2 inline-flex items-center gap-1.5 text-sm font-semibold text-stone-500 hover:text-brand-800">
                <x-ui.icon name="arrow-left" class="size-4" /> Kembali
            </a>
        @endif
        <h1 class="text-2xl font-extrabold tracking-tight text-stone-900 sm:text-3xl">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-1 text-sm text-stone-600">{{ $subtitle }}</p>
        @endif
    </div>
    @if ($slot->isNotEmpty())
        <div class="flex shrink-0 flex-wrap gap-2">{{ $slot }}</div>
    @endif
</div>
