@php($mahasiswa = $pengurus->mahasiswa)

<x-layouts.admin :title="$mahasiswa->nama">
    <div class="mb-8 flex flex-col justify-between gap-4 border-b border-stone-100 pb-6 sm:flex-row sm:items-center">
        <div class="flex items-start gap-4">
            <a href="{{ route('admin.bph.index') }}" aria-label="Kembali"
                class="flex size-11 shrink-0 items-center justify-center rounded-full border border-stone-300 text-stone-600 transition-colors hover:border-brand-800 hover:text-brand-800">
                <x-ui.icon name="arrow-left" class="size-5" />
            </a>
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-stone-900 sm:text-3xl">Detail BPH</h1>
                <p class="mt-1 text-sm text-stone-600">Data kepengurusan {{ $mahasiswa->nama }} periode
                    {{ $pengurus->periode->nama }}.</p>
            </div>
        </div>
        <div class="flex shrink-0 gap-2">
            <form method="POST" action="{{ route('admin.bph.destroy', $pengurus) }}"
                onsubmit="return confirm(@js('Hapus ' . $mahasiswa->nama . ' dari Data BPH?'))">
                @csrf @method('DELETE')
                <x-ui.button type="submit" variant="outline" icon="trash"
                    class="border-red-300 text-red-700 hover:bg-red-50">Hapus</x-ui.button>
            </form>
            <x-ui.button :href="route('admin.bph.edit', $pengurus)" icon="pencil">Edit Data</x-ui.button>
        </div>
    </div>

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[22rem_1fr]">
        <div class="rounded-2xl border border-stone-200 bg-white p-6 text-center shadow-sm">
            <x-admin.avatar :src="$pengurus->fotoUrl()" :alt="$mahasiswa->nama" size="lg" class="mx-auto mb-4" />
            <p class="text-lg font-bold text-stone-900">{{ $mahasiswa->nama }}</p>
            <p class="mb-3 text-sm text-stone-500 tabular-nums">{{ $mahasiswa->nim }}</p>
            <div class="flex flex-wrap justify-center gap-2">
                <x-ui.badge :variant="$pengurus->jabatan->badge()">{{ $pengurus->jabatan->label() }}</x-ui.badge>
                <x-ui.badge dot :variant="$pengurus->is_aktif ? 'success' : 'neutral'">{{ $pengurus->is_aktif ? 'Aktif' : 'Tidak Aktif' }}</x-ui.badge>
            </div>
        </div>

        <div class="space-y-6">
            <x-admin.card title="Kepengurusan">
                <dl class="grid grid-cols-1 gap-x-8 gap-y-4 text-sm sm:grid-cols-2">
                    @foreach ([
        'Jabatan' => $pengurus->jabatan->label(),
        'Periode' => $pengurus->periode->nama . ($pengurus->periode->is_aktif ? ' (aktif)' : ''),
        'Departemen' => $pengurus->departemen ? $pengurus->departemen->kode . ' — ' . $pengurus->departemen->nama : null,
        'Divisi' => $pengurus->divisi?->nama,
    ] as $label => $isi)
                        <div>
                            <dt class="text-xs font-semibold text-stone-500">{{ $label }}</dt>
                            <dd class="mt-0.5 font-medium text-stone-900">{{ filled($isi) ? $isi : '–' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </x-admin.card>

            <x-admin.card title="Data Mahasiswa">
                <dl class="grid grid-cols-1 gap-x-8 gap-y-4 text-sm sm:grid-cols-2">
                    @foreach ([
        'Angkatan' => $mahasiswa->angkatan,
        'Kelas' => $mahasiswa->kelas,
        'Email' => $mahasiswa->email,
        'No. WhatsApp' => $mahasiswa->whatsapp,
    ] as $label => $isi)
                        <div>
                            <dt class="text-xs font-semibold text-stone-500">{{ $label }}</dt>
                            <dd class="mt-0.5 font-medium text-stone-900">{{ filled($isi) ? $isi : '–' }}</dd>
                        </div>
                    @endforeach
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-semibold text-stone-500">Akun login</dt>
                        <dd class="mt-0.5 text-stone-900">
                            @if ($mahasiswa->user)
                                {{ $mahasiswa->user->email }}
                                <span class="text-stone-500">·
                                    {{ $pengurus->is_aktif && $pengurus->periode->is_aktif ? 'bisa membuka dashboard' : 'tidak bisa membuka dashboard (bukan pengurus aktif periode ini)' }}</span>
                            @else
                                <span class="text-stone-500">Belum punya akun. Akses dashboard didapat otomatis setelah
                                    ia mendaftar dengan NIM ini.</span>
                            @endif
                        </dd>
                    </div>
                </dl>
            </x-admin.card>

            @if ($riwayat->isNotEmpty())
                <x-admin.card title="Riwayat Kepengurusan Lain">
                    <ul class="divide-y divide-stone-100 text-sm">
                        @foreach ($riwayat as $item)
                            <li class="flex items-center justify-between gap-3 py-2.5">
                                <span>{{ $item->jabatan->label() }}{{ $item->departemen ? ' · ' . $item->departemen->kode : '' }}</span>
                                <a href="{{ route('admin.bph.show', $item) }}"
                                    class="font-semibold text-brand-700 hover:underline">{{ $item->periode->nama }}</a>
                            </li>
                        @endforeach
                    </ul>
                </x-admin.card>
            @endif
        </div>
    </div>
</x-layouts.admin>
