@php($isPdf = $materi->file_tipe === 'pdf')

<x-layouts.app :title="$materi->judul" :description="$materi->deskripsi" class="py-10 sm:py-14">
    <x-slot:hero>
        <x-site.page-hero :title="$materi->judul" breadcrumb="Materi" />
    </x-slot:hero>

    <x-ui.container width="max-w-4xl">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('materi.index') }}"
                class="group inline-flex items-center gap-2 text-sm font-bold text-brand-800 hover:text-brand-600">
                <x-ui.icon name="arrow-left" class="size-4 transition-transform group-hover:-translate-x-1" /> Semua
                Materi
            </a>
            @can('kelola-materi')
                <x-ui.button :href="route('admin.materi.edit', $materi)" variant="outline" size="sm" icon="pencil">Edit Materi</x-ui.button>
            @endcan
        </div>

        @unless ($materi->isTerbit())
            <p
                class="mb-6 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                <x-ui.icon name="eye-off" class="mt-0.5 size-5" /> Pratinjau: materi ini masih Draft dan belum terlihat oleh
                mahasiswa.
            </p>
        @endunless

        <article
            class="grid grid-cols-1 overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm md:grid-cols-[14rem_1fr]">
            <div @class([
                'flex min-h-48 items-center justify-center bg-gradient-to-br',
                'from-brand-50 to-brand-200' => $isPdf,
                'from-amber-50 to-orange-200' => !$isPdf,
            ])>
                <span @class([
                    'flex h-24 w-20 items-center justify-center rounded-xl text-xl font-black tracking-wider text-white uppercase shadow-lg',
                    'bg-brand-600' => $isPdf,
                    'bg-orange-500' => !$isPdf,
                ])>{{ $materi->file_tipe }}</span>
            </div>

            <div class="p-6 sm:p-8">
                <x-ui.badge variant="soft" class="mb-3">Semester {{ $materi->mataKuliah->semester }}</x-ui.badge>
                <h1 class="mb-4 text-2xl font-extrabold text-stone-900">{{ $materi->judul }}</h1>

                <dl class="mb-5 grid grid-cols-2 gap-4 text-sm">
                    @foreach ([
        'Mata Kuliah' => $materi->mataKuliah->nama,
        'Dosen' => $materi->dosen ?: '–',
        'Tahun Akademik' => $materi->tahun_ajaran,
        'Diterbitkan' => $materi->diterbitkan_at?->translatedFormat('d F Y') ?? '–',
        'Ukuran' => strtoupper($materi->file_tipe) . ' · ' . $materi->ukuranTampil(),
        'Diunduh' => $materi->jumlah_unduh . ' kali',
    ] as $label => $isi)
                        <div>
                            <dt class="text-xs font-semibold text-stone-500">{{ $label }}</dt>
                            <dd class="font-medium text-stone-900">{{ $isi }}</dd>
                        </div>
                    @endforeach
                </dl>

                <p class="mb-6 text-sm leading-relaxed whitespace-pre-line text-stone-700">{{ $materi->deskripsi }}</p>

                <div class="flex flex-wrap gap-2">
                    <x-ui.button :href="route('materi.unduh', $materi)" icon="download">Unduh Materi</x-ui.button>
                    @if ($isPdf)
                        {{-- PDF bisa dibaca langsung di browser. PPT/PPTX tidak bisa, jadi hanya unduh. --}}
                        <x-ui.button :href="route('materi.unduh', ['materi' => $materi, 'buka' => 1])" variant="outline" icon="eye" target="_blank">Buka di
                            Browser</x-ui.button>
                    @endif
                </div>
            </div>
        </article>
    </x-ui.container>
</x-layouts.app>
