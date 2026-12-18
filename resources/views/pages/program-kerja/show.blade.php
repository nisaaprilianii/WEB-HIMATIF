@php
    use App\Enums\StatusProgramKerja;

    $status = $pk->status();
    $nama = $pk->ketuaPelaksana?->mahasiswa?->nama;
@endphp

<x-layouts.app :title="$pk->nama" :description="\Illuminate\Support\Str::limit((string) $pk->deskripsi, 150)" class="py-10 sm:py-14">
    <x-slot:hero>
        <x-site.page-hero :title="$pk->nama" breadcrumb="Program Kerja" />
    </x-slot:hero>

    <x-ui.container width="max-w-3xl">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('sejarah.index') }}#program-kerja"
                class="group inline-flex items-center gap-2 text-sm font-bold text-brand-800 hover:text-brand-600">
                <x-ui.icon name="arrow-left" class="size-4 transition-transform group-hover:-translate-x-1" /> Semua Program Kerja
            </a>
            @can('view', $pk)
                <x-ui.button :href="route('admin.program-kerja.show', $pk)" variant="outline" size="sm" icon="pencil">Kelola</x-ui.button>
            @endcan
        </div>

        @unless ($pk->isTerbit())
            <p class="mb-6 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                <x-ui.icon name="eye-off" class="mt-0.5 size-5" />
                Pratinjau: program kerja ini belum diterbitkan ({{ $pk->visibilitas->label() }}).
            </p>
        @endunless

        <article class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm">
            <img src="{{ $pk->thumbnailUrl() }}" alt="{{ $pk->nama }}" class="aspect-video w-full object-cover">

            <div class="p-6 sm:p-10">
                <div class="mb-4 flex flex-wrap items-center gap-3 text-sm font-semibold text-stone-600">
                    <x-ui.badge variant="solid">{{ $pk->departemen?->kode ?? 'HIMATIF' }}</x-ui.badge>
                    <x-ui.badge :variant="$status->badge()" dot>{{ $status->label() }}</x-ui.badge>
                    @if ($pk->kategori)
                        <x-ui.badge variant="soft">{{ $pk->kategori }}</x-ui.badge>
                    @endif
                </div>

                <h1 class="mb-6 text-2xl leading-tight font-extrabold text-stone-900 sm:text-3xl">{{ $pk->nama }}</h1>

                <dl class="mb-8 grid grid-cols-1 gap-4 rounded-xl bg-stone-50 p-5 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold text-stone-500">Tanggal</dt>
                        <dd class="font-semibold text-stone-900">{{ $pk->tanggalLabel() }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-stone-500">Lokasi</dt>
                        <dd class="font-semibold text-stone-900">{{ $pk->lokasi ?: 'Akan diumumkan' }}</dd>
                    </div>
                    @if ($nama)
                        <div>
                            <dt class="text-xs font-semibold text-stone-500">Ketua Pelaksana</dt>
                            <dd class="font-semibold text-stone-900">{{ $nama }}</dd>
                        </div>
                    @endif
                    @if ($pk->target_peserta)
                        <div>
                            <dt class="text-xs font-semibold text-stone-500">Target Peserta</dt>
                            <dd class="font-semibold text-stone-900">{{ number_format($pk->target_peserta, 0, ',', '.') }} orang</dd>
                        </div>
                    @endif
                </dl>

                @if ($pk->deskripsi)
                    <div class="mb-8 text-base leading-relaxed text-stone-700">{!! nl2br(e($pk->deskripsi)) !!}</div>
                @endif

                <div class="flex flex-wrap gap-3">
                    @if ($pk->tautan_pendaftaran && $status !== StatusProgramKerja::Selesai && $status !== StatusProgramKerja::Batal)
                        <x-ui.button :href="$pk->tautan_pendaftaran" target="_blank" rel="noopener" icon="arrow-right">Daftar Sekarang</x-ui.button>
                    @endif
                    @if ($pk->tautan_dokumentasi && $status === StatusProgramKerja::Selesai)
                        <x-ui.button :href="$pk->tautan_dokumentasi" target="_blank" rel="noopener" variant="outline" icon="document">Lihat Dokumentasi</x-ui.button>
                    @endif
                </div>
            </div>
        </article>
    </x-ui.container>
</x-layouts.app>