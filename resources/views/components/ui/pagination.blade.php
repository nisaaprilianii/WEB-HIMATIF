{{--
    Paginasi bulat sesuai desain. Tidak tampil bila hanya 1 halaman.
    Hanya menampilkan halaman di sekitar halaman aktif (+ halaman pertama & terakhir),
    supaya 75 halaman tidak menjadi 75 tombol.
--}}
@props(['paginator', 'window' => 2])

@if ($paginator->hasPages())
    @php
        $base = 'flex size-10 items-center justify-center rounded-full text-sm font-semibold transition-colors';
        $current = $paginator->currentPage();
        $last = $paginator->lastPage();
        $pages = collect([1, $last])
            ->merge(range(max(1, $current - $window), min($last, $current + $window)))
            ->unique()
            ->sort()
            ->values();
    @endphp
    <nav aria-label="Navigasi halaman" class="mt-8 flex flex-wrap items-center justify-center gap-2">
        @if ($paginator->onFirstPage())
            <span class="{{ $base }} border border-stone-200 text-stone-300"><x-ui.icon name="arrow-left"
                    class="size-4" /></span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}"
                class="{{ $base }} border border-stone-300 text-stone-600 hover:bg-stone-100"
                aria-label="Halaman sebelumnya"><x-ui.icon name="arrow-left" class="size-4" /></a>
        @endif

        @foreach ($pages as $i => $page)
            @if ($i > 0 && $page - $pages[$i - 1] > 1)
                <span class="px-1 text-stone-400" aria-hidden="true">…</span>
            @endif
            @if ($page === $current)
                <span class="{{ $base }} bg-brand-800 text-white shadow-sm"
                    aria-current="page">{{ $page }}</span>
            @else
                <a href="{{ $paginator->url($page) }}"
                    class="{{ $base }} text-stone-700 hover:bg-stone-100">{{ $page }}</a>
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}"
                class="{{ $base }} border border-stone-300 text-stone-600 hover:bg-stone-100"
                aria-label="Halaman berikutnya"><x-ui.icon name="arrow-right" class="size-4" /></a>
        @else
            <span class="{{ $base }} border border-stone-200 text-stone-300"><x-ui.icon name="arrow-right"
                    class="size-4" /></span>
        @endif
    </nav>
@endif
