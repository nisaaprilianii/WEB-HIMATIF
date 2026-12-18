@php
    $status = $pk->status();
@endphp

<x-layouts.admin :title="$pk->nama">
    <x-admin.page-header :title="$pk->nama" :back="route('admin.program-kerja.index')">
        @can('update', $pk)
            <x-ui.button :href="route('admin.program-kerja.edit', $pk)" variant="outline" icon="pencil">Edit</x-ui.button>
        @endcan
        @can('delete', $pk)
            <form method="POST" action="{{ route('admin.program-kerja.destroy', $pk) }}"
                onsubmit="return confirm(@js('Hapus program kerja ' . $pk->nama . '?'))">
                @csrf
                @method('DELETE')
                <x-ui.button type="submit" variant="outline">Hapus</x-ui.button>
            </form>
        @endcan
    </x-admin.page-header>

    <x-admin.card class="mb-6" title="Publikasi" :subtitle="$pk->isTerbit()
        ? 'Tampil di website (beranda & halaman Sejarah).'
        : 'Terlihat seluruh BPH, belum tampil di website.'">
        <div class="flex flex-wrap items-center gap-3">
            <x-ui.badge :variant="$pk->visibilitas->badge()" dot>{{ $pk->visibilitas->label() }}</x-ui.badge>

            @can('terbitkan', $pk)
                <form method="POST" action="{{ route('admin.program-kerja.visibilitas', $pk) }}"
                    onsubmit="return confirm(@js($pk->isTerbit() ? 'Batalkan publish? Program kerja akan hilang dari website.' : 'Publish program kerja ini ke website?'))">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="visibilitas" value="{{ $pk->isTerbit() ? 'internal' : 'terbit' }}">
                    <x-ui.button type="submit" :variant="$pk->isTerbit() ? 'outline' : 'primary'" size="sm">
                        {{ $pk->isTerbit() ? 'Batal Publish' : 'Publish' }}
                    </x-ui.button>
                </form>
            @endcan

            @if ($pk->isTerbit())
                <x-ui.button :href="route('program-kerja.show', $pk)" variant="outline" size="sm" icon-right="arrow-right">Lihat di
                    Website</x-ui.button>
            @endif
        </div>
    </x-admin.card>

    @php
        $kp = $pk->kepanitiaan;
    @endphp

    @can('lihatKepanitiaan', $pk)
        <x-admin.card class="mb-6" title="Kepanitiaan" :subtitle="$kp ? 'Susunan panitia beserta jobdesk tiap divisi.' : 'Belum ada daftar kepanitiaan.'">
            <div class="flex flex-wrap items-center gap-3">
                @if ($kp)
                    <x-ui.badge :variant="$kp->status->badge()" dot>{{ $kp->status->label() }}</x-ui.badge>
                    <x-ui.button :href="route('admin.kepanitiaan.show', $pk)" variant="outline" size="sm" icon="document">Lihat Daftar
                        Kepanitiaan</x-ui.button>
                    <x-ui.button :href="route('admin.kepanitiaan.pdf', $pk)" variant="outline" size="sm" icon="download">PDF</x-ui.button>
                    <x-ui.button :href="route('admin.kepanitiaan.word', $pk)" variant="outline" size="sm" icon="download">Word</x-ui.button>
                @else
                    @can('kelolaKepanitiaan', $pk)
                        <x-ui.button :href="route('admin.kepanitiaan.edit', $pk)" size="sm" icon="plus">Buat Daftar Kepanitiaan</x-ui.button>
                    @endcan
                @endif
            </div>
        </x-admin.card>
    @endcan

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[1fr_1.4fr]">
        <x-admin.card title="Informasi">
            <dl class="space-y-4 text-sm">
                <div class="flex flex-wrap gap-2">
                    <x-ui.badge variant="solid">{{ $pk->departemen?->kode ?? 'HIMATIF' }}</x-ui.badge>
                    <x-ui.badge :variant="$status->badge()" dot>{{ $status->label() }}</x-ui.badge>
                    @if ($pk->kategori)
                        <x-ui.badge variant="soft">{{ $pk->kategori }}</x-ui.badge>
                    @endif
                </div>
                @foreach ([
        'Periode' => $pk->periode->nama,
        'Departemen' => $pk->departemen?->nama ?? 'Tingkat Himpunan',
        'Ketua Pelaksana' => $pk->ketuaPelaksana?->mahasiswa?->nama ?? 'Belum ditentukan',
        'Tanggal' => $pk->tanggalLabel(),
        'Lokasi' => $pk->lokasi ?: '-',
        'Target Peserta' => $pk->target_peserta ? number_format($pk->target_peserta, 0, ',', '.') . ' orang' : '-',
        'Dibuat oleh' => $pk->pembuat?->name ?? '-',
    ] as $label => $nilai)
                    <div>
                        <dt class="text-xs font-semibold text-stone-500">{{ $label }}</dt>
                        <dd class="font-semibold text-stone-900">{{ $nilai }}</dd>
                    </div>
                @endforeach
                <div>
                    <dt class="text-xs font-semibold text-stone-500">Tautan</dt>
                    <dd class="space-y-1 font-semibold">
                        @if ($pk->tautan_dokumentasi)
                            <a href="{{ $pk->tautan_dokumentasi }}" target="_blank" rel="noopener"
                                class="block text-brand-800 hover:underline">Dokumentasi (Drive)</a>
                        @endif
                        @if ($pk->tautan_pendaftaran)
                            <a href="{{ $pk->tautan_pendaftaran }}" target="_blank" rel="noopener"
                                class="block text-brand-800 hover:underline">Pendaftaran</a>
                        @endif
                        @unless ($pk->tautan_dokumentasi || $pk->tautan_pendaftaran)
                            <span class="text-stone-900">-</span>
                        @endunless
                    </dd>
                </div>
            </dl>
        </x-admin.card>

        <div class="space-y-6">
            @if ($pk->thumbnail)
                <img src="{{ $pk->thumbnailUrl() }}" alt="{{ $pk->nama }}"
                    class="aspect-video w-full rounded-2xl border border-stone-200 object-cover">
            @endif
            <x-admin.card title="Deskripsi">
                @if ($pk->deskripsi)
                    <div class="text-sm leading-relaxed text-stone-700">{!! nl2br(e($pk->deskripsi)) !!}</div>
                @else
                    <p class="text-sm text-stone-500">Belum ada deskripsi.</p>
                @endif
            </x-admin.card>
        </div>
    </div>
</x-layouts.admin>
