@php
    use App\Enums\StatusSertifikat;

    $keterangan = $mahasiswa?->keterangan();
    $sertifikat = $mahasiswa?->sertifikat_status;
    $kotak = 'rounded-2xl border border-stone-200 bg-white p-6 shadow-sm sm:p-8';
@endphp

<x-layouts.app title="Profil Saya" class="py-10 sm:py-14">
    <x-slot:hero>
        <x-site.page-hero title="Profil Saya" subtitle="Kelola data diri Anda" />
    </x-slot:hero>

    <x-ui.container width="max-w-5xl" class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[18rem_1fr]">
        {{-- Ringkasan akun --}}
        <aside class="{{ $kotak }} text-center lg:sticky lg:top-6">
            <span class="mx-auto mb-4 flex size-20 items-center justify-center rounded-full bg-brand-100 text-brand-800">
                <x-ui.icon name="user" class="size-10" />
            </span>
            <p class="text-lg font-bold text-stone-900">{{ $user->name }}</p>
            @if ($mahasiswa)
                <p class="mb-3 text-sm text-stone-500 tabular-nums">{{ $mahasiswa->nim }}</p>
                <x-ui.badge dot :variant="$keterangan['badge']">{{ $keterangan['label'] }}</x-ui.badge>
            @else
                <p class="mb-3 text-sm text-stone-500">{{ $user->role->label() }}</p>
            @endif
            <dl class="mt-6 space-y-2 border-t border-stone-100 pt-5 text-left text-sm">
                <div>
                    <dt class="text-xs font-semibold text-stone-500">Email login</dt>
                    <dd class="truncate font-medium text-stone-900">{{ $user->email }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-stone-500">Akun dibuat</dt>
                    <dd class="font-medium text-stone-900">{{ $user->created_at->translatedFormat('d F Y') }}</dd>
                </div>
            </dl>
        </aside>

        <div class="space-y-6">
            <x-ui.alert class="mb-0" />

            @if ($mahasiswa)
                {{-- Data diri --}}
                <section class="{{ $kotak }}">
                    <h2 class="mb-1 text-xl font-bold text-brand-800">Data Diri</h2>
                    <p class="mb-5 text-sm text-stone-600">Nama, NIM, dan angkatan hanya bisa diubah pengurus. Hubungi
                        pengurus bila ada yang salah.</p>

                    <dl class="mb-6 grid grid-cols-1 gap-4 rounded-xl bg-stone-50 p-4 text-sm sm:grid-cols-3">
                        @foreach (['Nama Lengkap' => $mahasiswa->nama, 'NIM' => $mahasiswa->nim, 'Angkatan' => $mahasiswa->angkatan] as $label => $isi)
                            <div>
                                <dt class="text-xs font-semibold text-stone-500">{{ $label }}</dt>
                                <dd class="font-medium text-stone-900">{{ $isi }}</dd>
                            </div>
                        @endforeach
                    </dl>

                    <form method="POST" action="{{ route('profil.update') }}"
                        class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        @csrf @method('PATCH')
                        <x-form.input name="kelas" label="Kelas" :value="$mahasiswa->kelas" placeholder="Contoh: TIF RP 24A"
                            required />
                        <x-form.input type="tel" name="whatsapp" label="Nomor WhatsApp" :value="$mahasiswa->whatsapp"
                            placeholder="081234567890" required />
                        <div class="sm:col-span-2">
                            <x-ui.button type="submit" icon="save">Simpan Data Diri</x-ui.button>
                        </div>
                    </form>
                </section>

                {{-- Sertifikat PEKMAT --}}
                <section class="{{ $kotak }}">
                    <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="mb-1 text-xl font-bold text-brand-800">Sertifikat PEKMAT</h2>
                            <p class="text-sm text-stone-600">Sertifikat yang disetujui pengurus mengubah keterangan
                                Anda menjadi <strong>Anggota Aktif</strong>.</p>
                        </div>
                        @if ($sertifikat)
                            <x-ui.badge dot :variant="$sertifikat->badge()">{{ $sertifikat->label() }}</x-ui.badge>
                        @endif
                    </div>

                    @if ($sertifikat === StatusSertifikat::Disetujui)
                        <p
                            class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
                            <x-ui.icon name="check-circle" class="mt-0.5 size-5" />
                            Sertifikat Anda sudah disetujui. Anda tercatat sebagai Anggota Aktif HIMATIF.
                        </p>
                    @elseif ($sertifikat === StatusSertifikat::Menunggu)
                        <p
                            class="mb-5 flex items-start gap-3 rounded-xl border border-brand-200 bg-brand-50 p-4 text-sm text-brand-900">
                            <x-ui.icon name="clock" class="mt-0.5 size-5" />
                            Sertifikat sudah terkirim dan sedang menunggu verifikasi pengurus. Anda boleh mengganti file
                            bila salah unggah.
                        </p>
                    @elseif ($sertifikat === StatusSertifikat::Ditolak)
                        <p
                            class="mb-5 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                            <x-ui.icon name="exclamation-circle" class="mt-0.5 size-5" />
                            <span>Sertifikat
                                ditolak{{ $mahasiswa->sertifikat_catatan ? ': ' . $mahasiswa->sertifikat_catatan : '.' }}
                                Silakan unggah ulang.</span>
                        </p>
                    @endif

                    @if ($mahasiswa->punyaSertifikat())
                        <a href="{{ route('profil.sertifikat') }}" target="_blank"
                            class="mb-5 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 hover:underline">
                            <x-ui.icon name="eye" class="size-4" /> Lihat file yang dikirim
                        </a>
                    @endif

                    @unless ($sertifikat === StatusSertifikat::Disetujui)
                        <form method="POST" action="{{ route('profil.sertifikat.store') }}" enctype="multipart/form-data"
                            class="flex flex-col gap-3 sm:flex-row sm:items-end">
                            @csrf
                            <x-form.input type="file" name="file_sertifikat" label="File sertifikat"
                                accept=".pdf,.jpg,.jpeg,.png" hint="PDF, JPG, atau PNG. Maks 5 MB."
                                class="file:mr-3 file:rounded-lg file:border-0 file:bg-brand-100 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-brand-800"
                                required />
                            <x-ui.button type="submit" icon="upload"
                                class="sm:mb-6">{{ $mahasiswa->punyaSertifikat() ? 'Kirim Ulang' : 'Kirim Sertifikat' }}</x-ui.button>
                        </form>
                    @endunless
                </section>
            @endif

            {{-- Riwayat aspirasi (F7) --}}
            <section class="{{ $kotak }}">
                <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="mb-1 text-xl font-bold text-brand-800">Riwayat Aspirasi</h2>
                        <p class="text-sm text-stone-600">Status dan tanggapan pengurus atas aspirasi yang Anda kirim.
                        </p>
                    </div>
                    <x-ui.button :href="route('aspirasi.index')" variant="outline" size="sm" icon="send">Kirim
                        Aspirasi</x-ui.button>
                </div>

                @forelse ($aspirasis as $aspirasi)
                    <article class="mb-3 rounded-xl border border-stone-200 p-4 last:mb-0">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h3 class="font-bold text-stone-900">{{ $aspirasi->judul }}</h3>
                                <p class="text-xs text-stone-500">{{ $aspirasi->jenisLabel() }} ·
                                    {{ $aspirasi->created_at->translatedFormat('d F Y') }}</p>
                            </div>
                            <x-ui.badge dot :variant="$aspirasi->status->badge()">{{ $aspirasi->status->label() }}</x-ui.badge>
                        </div>
                        <p class="mt-2 line-clamp-2 text-sm text-stone-600">{{ $aspirasi->isi }}</p>
                        @if ($aspirasi->tanggapan)
                            <div class="mt-3 rounded-lg border-l-4 border-brand-800 bg-brand-50 p-3 text-sm">
                                <p class="mb-1 text-xs font-bold text-brand-800">Tanggapan pengurus ·
                                    {{ $aspirasi->ditanggapi_at->translatedFormat('d F Y') }}</p>
                                <p class="whitespace-pre-line text-stone-800">{{ $aspirasi->tanggapan }}</p>
                            </div>
                        @endif
                    </article>
                @empty
                    <p class="rounded-xl bg-stone-50 p-4 text-sm text-stone-600">Anda belum pernah mengirim aspirasi.
                    </p>
                @endforelse
            </section>

            {{-- Password --}}
            <section class="{{ $kotak }}">
                <h2 class="mb-5 text-xl font-bold text-brand-800">Ganti Password</h2>
                <form method="POST" action="{{ route('profil.password') }}"
                    class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @csrf @method('PUT')
                    <div class="sm:col-span-2">
                        <x-form.password name="password_lama" label="Password Lama" autocomplete="current-password"
                            required />
                    </div>
                    <x-form.password name="password" label="Password Baru" placeholder="Minimal 8 karakter"
                        autocomplete="new-password" required />
                    <x-form.password name="password_confirmation" label="Konfirmasi Password Baru"
                        autocomplete="new-password" required />
                    <div class="sm:col-span-2">
                        <x-ui.button type="submit" icon="save">Ganti Password</x-ui.button>
                    </div>
                </form>
            </section>
        </div>
    </x-ui.container>
</x-layouts.app>
