<x-layouts.admin :title="$rapat->judul">
    <x-admin.page-header :title="$rapat->judul" :back="route('admin.rapat.index')">
        @can('lihatBeritaAcara', $rapat)
            <x-ui.button :href="route('admin.berita-acara.show', $rapat)" variant="outline" icon="document">Berita Acara</x-ui.button>
        @endcan
        @can('lihatAbsensi', $rapat)
            <x-ui.button :href="route('admin.rapat.absensi.index', $rapat)" variant="outline" icon="clipboard">Kehadiran</x-ui.button>
        @endcan
        @can('kelolaAbsensi', $rapat)
            <x-ui.button :href="route('admin.rapat.absensi.layar', $rapat)" icon="clipboard">Layar QR</x-ui.button>
        @endcan
        @if ($bisaKelola)
            <x-ui.button :href="route('admin.rapat.edit', $rapat)" variant="outline" icon="pencil">Edit</x-ui.button>
            <form method="POST" action="{{ route('admin.rapat.destroy', $rapat) }}"
                onsubmit="return confirm(@js('Hapus rapat ' . $rapat->judul . '?'))">
                @csrf
                @method('DELETE')
                <x-ui.button type="submit" variant="outline">Hapus</x-ui.button>
            </form>
        @endif
    </x-admin.page-header>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[1fr_1.4fr]">
        <x-admin.card title="Informasi Rapat">
            <dl class="space-y-4 text-sm">
                <div class="flex flex-wrap gap-2">
                    <x-ui.badge :variant="$rapat->jenis->badge()">{{ $rapat->jenis->label() }}</x-ui.badge>
                    <x-ui.badge :variant="$rapat->status->badge()" dot>{{ $rapat->status->label() }}</x-ui.badge>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-stone-500">Tanggal</dt>
                    <dd class="font-semibold text-stone-900">
                        {{ $rapat->tanggal->locale('id')->translatedFormat('l, d F Y') }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-stone-500">Waktu</dt>
                    <dd class="font-semibold text-stone-900">{{ $rapat->waktuLabel() }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-stone-500">Tempat</dt>
                    <dd class="text-stone-900">
                        {{ $rapat->lokasi ?: '-' }}
                        @if ($rapat->tautan_online)
                            <a href="{{ $rapat->tautan_online }}" target="_blank" rel="noopener noreferrer"
                                class="ml-1 font-semibold text-brand-700 hover:underline">Buka tautan online</a>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-stone-500">Peserta</dt>
                    <dd class="text-stone-900">{{ $rapat->sasaranLabel() }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-stone-500">Penyelenggara</dt>
                    <dd class="text-stone-900">{{ $rapat->penyelenggaraLabel() }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-stone-500">Periode</dt>
                    <dd class="text-stone-900">{{ $rapat->periode->nama }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-stone-500">Dijadwalkan oleh</dt>
                    <dd class="text-stone-900">{{ $rapat->pembuat?->name ?? '-' }}</dd>
                </div>
                @if ($rapat->deskripsi)
                    <div>
                        <dt class="text-xs font-semibold text-stone-500">Agenda / pembahasan</dt>
                        <dd class="whitespace-pre-line text-stone-900">{{ $rapat->deskripsi }}</dd>
                    </div>
                @endif
            </dl>
        </x-admin.card>

        <x-admin.card :title="'Peserta (' . $peserta->count() . ')'">
            @if ($peserta->isEmpty())
                <x-ui.empty-state compact icon="users" class="border-none bg-stone-50" title="Belum ada peserta"
                    message="Tidak ada pengurus aktif yang cocok dengan jenis rapat ini." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-120 text-left text-sm">
                        <thead class="text-xs font-bold tracking-wide text-stone-500 uppercase">
                            <tr>
                                <th class="py-2 pr-4">Nama</th>
                                <th class="py-2 pr-4">Jabatan</th>
                                <th class="py-2">Unit</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @foreach ($peserta as $p)
                                <tr>
                                    <td class="py-3 pr-4">
                                        <p class="font-semibold text-stone-900">{{ $p->mahasiswa->nama }}</p>
                                        <p class="text-xs text-stone-500">{{ $p->mahasiswa->nim }}</p>
                                    </td>
                                    <td class="py-3 pr-4">
                                        <x-ui.badge :variant="$p->jabatan->badge()">{{ $p->jabatan->label() }}</x-ui.badge>
                                    </td>
                                    <td class="py-3 text-stone-600">
                                        {{ $p->divisi?->nama ?? ($p->departemen?->kode ?? 'Pengurus Inti') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-admin.card>
    </div>
</x-layouts.admin>
