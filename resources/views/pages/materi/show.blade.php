@php($isPdf = $materi['type'] === 'pdf')

<x-layouts.app :title="$materi['title']" class="py-10 sm:py-14">
    <x-slot:hero>
        <x-site.page-hero :title="$materi['title']" breadcrumb="Materi" />
    </x-slot:hero>

    <x-ui.container width="max-w-4xl">
        <a href="{{ route('materi.index', request()->only('demo')) }}"
            class="group mb-6 inline-flex items-center gap-2 text-sm font-bold text-brand-800 hover:text-brand-600">
            <x-ui.icon name="arrow-left" class="size-4 transition-transform group-hover:-translate-x-1" /> Semua Materi
        </a>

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
                ])>{{ $materi['type'] }}</span>
            </div>

            <div class="p-6 sm:p-8">
                <x-ui.badge variant="soft" class="mb-3">Semester {{ $materi['semester'] }}</x-ui.badge>
                <h1 class="mb-4 text-2xl font-extrabold text-stone-900">{{ $materi['title'] }}</h1>

                <dl class="mb-5 grid grid-cols-2 gap-4 text-sm">
                    @foreach (['Program Studi' => $materi['prodi'], 'Dosen' => $materi['dosen'], 'Diunggah' => $materi['date'], 'Ukuran' => $materi['size']] as $label => $isi)
                        <div>
                            <dt class="text-xs font-semibold text-stone-500">{{ $label }}</dt>
                            <dd class="font-medium text-stone-900">{{ $isi }}</dd>
                        </div>
                    @endforeach
                </dl>

                <p class="mb-6 text-sm leading-relaxed text-stone-700">{{ $materi['description'] }}</p>

                {{-- Tombol unduh aktif setelah modul Materi (file sungguhan) dibuat. --}}
                <x-ui.button icon="download" disabled>Unduh Materi</x-ui.button>
                <p class="mt-2 text-xs text-stone-500">File belum tersedia: ini masih data contoh.</p>
            </div>
        </article>
    </x-ui.container>
</x-layouts.app>
