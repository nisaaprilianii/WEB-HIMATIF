<x-layouts.app :title="$berita->judul" :description="$berita->ringkasan" class="py-10 sm:py-14">
    <x-slot:hero>
        <x-site.page-hero :title="$berita->judul" breadcrumb="Berita" />
    </x-slot:hero>

    <x-ui.container width="max-w-3xl">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('berita.index') }}"
                class="group inline-flex items-center gap-2 text-sm font-bold text-brand-800 hover:text-brand-600">
                <x-ui.icon name="arrow-left" class="size-4 transition-transform group-hover:-translate-x-1" /> Semua
                Berita
            </a>
            @can('kelola-berita')
                <x-ui.button :href="route('admin.berita.edit', $berita)" variant="outline" size="sm" icon="pencil">Edit Berita</x-ui.button>
            @endcan
        </div>

        {{-- Hanya admin yang bisa melihat berita yang belum tayang (pratinjau). --}}
        @unless ($berita->isTayang())
            <p
                class="mb-6 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                <x-ui.icon name="eye-off" class="mt-0.5 size-5" />
                {{ $berita->isTerjadwal()
                    ? 'Pratinjau: berita ini terjadwal tampil pada ' . $berita->diterbitkan_at->translatedFormat('d F Y, H.i') . '.'
                    : 'Pratinjau: berita ini masih Draft dan belum terlihat oleh pengunjung.' }}
            </p>
        @endunless

        <article class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm">
            <img src="{{ $berita->thumbnailUrl() }}" alt="{{ $berita->judul }}"
                class="aspect-[16/9] w-full object-cover">

            <div class="p-6 sm:p-10">
                <div class="mb-4 flex flex-wrap items-center gap-3 text-sm font-semibold text-stone-600">
                    <x-ui.badge variant="solid">{{ $berita->kategori }}</x-ui.badge>
                    <span class="inline-flex items-center gap-1.5">
                        <x-ui.icon name="calendar" class="size-4 text-brand-700" />
                        {{ $berita->diterbitkan_at->translatedFormat('d F Y') }}
                    </span>
                </div>

                <h1 class="mb-4 text-2xl leading-tight font-extrabold text-stone-900 sm:text-3xl">{{ $berita->judul }}
                </h1>
                <p class="mb-8 border-l-4 border-brand-200 pl-4 text-base leading-relaxed text-stone-600">
                    {{ $berita->ringkasan }}</p>

                {{-- {!! !!} aman di sini karena konten SUDAH dibersihkan HtmlBersih saat disimpan. --}}
                <div class="trix-content konten-berita">{!! $berita->konten !!}</div>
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
