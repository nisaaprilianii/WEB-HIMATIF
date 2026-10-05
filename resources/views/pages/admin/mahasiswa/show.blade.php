@php($statusAkun = $mahasiswa->statusAkun())

<x-layouts.admin :title="$mahasiswa->nama">
    <div class="mb-8 flex flex-col justify-between gap-4 border-b border-stone-100 pb-6 sm:flex-row sm:items-center">
        <div class="flex items-start gap-4">
            <a href="{{ route('admin.mahasiswa.index') }}" aria-label="Kembali"
                class="flex size-11 shrink-0 items-center justify-center rounded-full border border-stone-300 text-stone-600 transition-colors hover:border-brand-800 hover:text-brand-800">
                <x-ui.icon name="arrow-left" class="size-5" />
            </a>
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-stone-900 sm:text-3xl">Detail Mahasiswa</h1>
                <p class="mt-1 text-sm text-stone-600">Data lengkap mahasiswa yang terdaftar dalam sistem HIMATIF.</p>
            </div>
        </div>
        <div class="flex shrink-0 gap-2">
            @unless ($mahasiswa->user_id)
                <form method="POST" action="{{ route('admin.mahasiswa.destroy', $mahasiswa) }}"
                    onsubmit="return confirm(@js('Hapus ' . $mahasiswa->nama . ' (' . $mahasiswa->nim . ')?'))">
                    @csrf @method('DELETE')
                    <x-ui.button type="submit" variant="outline" icon="trash"
                        class="border-red-300 text-red-700 hover:bg-red-50">Hapus</x-ui.button>
                </form>
            @endunless
            <x-ui.button :href="route('admin.mahasiswa.edit', $mahasiswa)" icon="pencil">Edit Data</x-ui.button>
        </div>
    </div>

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[22rem_1fr]">
        <div class="rounded-2xl border border-stone-200 bg-white p-6 text-center shadow-sm">
            <span
                class="mx-auto mb-4 flex size-20 items-center justify-center rounded-full bg-brand-100 text-brand-800">
                <x-ui.icon name="user" class="size-10" />
            </span>
            <p class="text-lg font-bold text-stone-900">{{ $mahasiswa->nama }}</p>
            <p class="mb-3 text-sm text-stone-500 tabular-nums">{{ $mahasiswa->nim }}</p>
            <x-ui.badge dot :variant="$mahasiswa->status->badge()">{{ $mahasiswa->status->label() }}</x-ui.badge>
        </div>

        <div class="space-y-6">
            <x-admin.card title="Data Mahasiswa">
                <dl class="grid grid-cols-1 gap-x-8 gap-y-4 text-sm sm:grid-cols-2">
                    @foreach ([
        'Nama Lengkap' => $mahasiswa->nama,
        'NIM' => $mahasiswa->nim,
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
                </dl>
            </x-admin.card>

            <x-admin.card title="Akun & Verifikasi">
                <dl class="space-y-4 text-sm">
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-stone-600">Status Akun</dt>
                        <dd class="text-right">
                            <x-ui.badge :variant="$statusAkun['badge']">{{ $statusAkun['label'] }}</x-ui.badge>
                            @if ($mahasiswa->user)
                                <p class="mt-1 text-xs text-stone-500">{{ $mahasiswa->user->email }}</p>
                            @endif
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-stone-600">Sertifikat PEKMAT</dt>
                        <dd>
                            @if ($mahasiswa->punyaSertifikat())
                                <a href="{{ route('admin.mahasiswa.sertifikat', $mahasiswa) }}" target="_blank"
                                    class="inline-flex items-center gap-1.5 font-semibold text-brand-700 hover:underline">
                                    <x-ui.icon name="eye" class="size-4" /> Lihat sertifikat
                                </a>
                            @else
                                <x-ui.badge variant="neutral">Belum ada</x-ui.badge>
                            @endif
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-stone-600">Terdaftar di sistem</dt>
                        <dd class="text-stone-900">{{ $mahasiswa->created_at->translatedFormat('d F Y') }}</dd>
                    </div>
                </dl>
            </x-admin.card>
        </div>
    </div>
</x-layouts.admin>
