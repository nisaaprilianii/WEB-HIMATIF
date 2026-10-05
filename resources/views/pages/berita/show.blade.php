<x-layouts.app :title="$berita['title']" class="py-10 sm:py-14">
    <x-slot:hero>
        <x-site.page-hero :title="$berita['title']" breadcrumb="Berita" />
    </x-slot:hero>

    <x-ui.container width="max-w-3xl">
        <a href="{{ route('berita.index', request()->only('demo')) }}"
            class="group mb-6 inline-flex items-center gap-2 text-sm font-bold text-brand-800 hover:text-brand-600">
            <x-ui.icon name="arrow-left" class="size-4 transition-transform group-hover:-translate-x-1" /> Semua Berita
        </a>

        <article class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm">
            <img src="{{ asset($berita['image']) }}" alt="{{ $berita['title'] }}"
                class="aspect-video w-full object-cover">

            <div class="p-6 sm:p-10">
                <div class="mb-4 flex flex-wrap items-center gap-3 text-sm font-semibold text-stone-600">
                    <x-ui.badge variant="solid">{{ $berita['category'] }}</x-ui.badge>
                    <span class="inline-flex items-center gap-1.5">
                        <x-ui.icon name="calendar" class="size-4 text-brand-700" /> {{ $berita['date'] }}
                    </span>
                </div>

                <h1 class="mb-5 text-2xl leading-tight font-extrabold text-stone-900 sm:text-3xl">{{ $berita['title'] }}
                </h1>

                {{-- Data contoh hanya punya ringkasan. Isi lengkap datang dari modul Berita. --}}
                <div class="space-y-4 text-base leading-relaxed text-stone-700">
                    <p>{{ $berita['excerpt'] }}</p>
                </div>
            </div>
        </article>
    </x-ui.container>

    @if ($lainnya->isNotEmpty())
        <x-ui.container class="mt-16">
            <x-ui.section-heading title="Berita Lainnya" />
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($lainnya as $item)
                    <x-card.berita :item="$item" />
                @endforeach
            </div>
        </x-ui.container>
    @endif
</x-layouts.app>
