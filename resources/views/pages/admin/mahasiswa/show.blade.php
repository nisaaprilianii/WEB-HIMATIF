@php
    use App\Enums\StatusSertifikat;

    $statusAkun = $mahasiswa->statusAkun();
    $keterangan = $mahasiswa->keterangan();
    $sertifikat = $mahasiswa->sertifikat_status;
@endphp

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
            @unless ($mahasiswa->user_id || $mahasiswa->pengurus()->exists())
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
            <x-ui.badge dot :variant="$keterangan['badge']">{{ $keterangan['label'] }}</x-ui.badge>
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
                        <dt class="text-stone-600">Terdaftar di sistem</dt>
                        <dd class="text-stone-900">{{ $mahasiswa->created_at->translatedFormat('d F Y') }}</dd>
                    </div>
                </dl>
            </x-admin.card>

            <x-admin.card title="Sertifikat PEKMAT"
                subtitle="Disetujui = Anggota Aktif. Belum ada / menunggu / ditolak = Mahasiswa TIF.">
                @if (!$mahasiswa->punyaSertifikat())
                    <p class="text-sm text-stone-600">
                        Belum ada sertifikat. Mahasiswa bisa mengunggahnya dari halaman <strong>Profil Saya</strong>,
                        atau admin mengunggahnya lewat <a href="{{ route('admin.mahasiswa.edit', $mahasiswa) }}"
                            class="font-semibold text-brand-700 underline">Edit Data</a>.
                    </p>
                @else
                    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                        <div class="text-sm">
                            <x-ui.badge dot :variant="$sertifikat->badge()">{{ $sertifikat->label() }}</x-ui.badge>
                            @if ($mahasiswa->sertifikat_diverifikasi_at)
                                <p class="mt-1.5 text-xs text-stone-500">
                                    oleh {{ $mahasiswa->verifikator?->name ?? 'akun yang sudah dihapus' }} ·
                                    {{ $mahasiswa->sertifikat_diverifikasi_at->translatedFormat('d F Y, H:i') }}
                                </p>
                            @endif
                        </div>
                        <x-ui.button :href="route('admin.mahasiswa.sertifikat', $mahasiswa)" target="_blank" variant="outline" size="sm"
                            icon="eye">Lihat File</x-ui.button>
                    </div>

                    @if ($sertifikat === StatusSertifikat::Ditolak && $mahasiswa->sertifikat_catatan)
                        <p class="mb-5 rounded-xl border border-stone-200 bg-stone-50 p-3 text-sm text-stone-700">
                            <span class="font-semibold">Alasan ditolak:</span> {{ $mahasiswa->sertifikat_catatan }}
                        </p>
                    @endif

                    <div class="flex flex-wrap items-start gap-3 border-t border-stone-100 pt-5">
                        @unless ($sertifikat === StatusSertifikat::Disetujui)
                            <form method="POST" action="{{ route('admin.mahasiswa.verifikasi', $mahasiswa) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="keputusan" value="setujui">
                                <x-ui.button type="submit" size="sm" icon="check-circle">Setujui
                                    Sertifikat</x-ui.button>
                            </form>
                        @endunless

                        @unless ($sertifikat === StatusSertifikat::Ditolak)
                            {{-- <details> = buka-tutup tanpa JavaScript --}}
                            <details class="group w-full sm:w-auto sm:flex-1" @if ($errors->has('catatan')) open @endif>
                                <summary
                                    class="inline-flex cursor-pointer list-none items-center gap-2 rounded-xl border border-red-300 px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-50">
                                    <x-ui.icon name="x" class="size-4" />
                                    {{ $sertifikat === StatusSertifikat::Disetujui ? 'Cabut Persetujuan' : 'Tolak Sertifikat' }}
                                </summary>
                                <form method="POST" action="{{ route('admin.mahasiswa.verifikasi', $mahasiswa) }}"
                                    class="mt-3 space-y-3">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="keputusan" value="tolak">
                                    <x-form.textarea name="catatan" label="Alasan" rows="2" maxlength="255" required
                                        placeholder="Contoh: file buram, nama di sertifikat berbeda, bukan sertifikat PEKMAT" />
                                    <button type="submit"
                                        class="rounded-xl bg-red-700 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-red-800">Simpan
                                        Penolakan</button>
                                </form>
                            </details>
                        @endunless
                    </div>
                @endif
            </x-admin.card>
        </div>
    </div>
</x-layouts.admin>
