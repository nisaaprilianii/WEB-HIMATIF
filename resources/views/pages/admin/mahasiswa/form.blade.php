@php
    $baru = !$mahasiswa->exists;
    $punyaAkun = (bool) $mahasiswa->user_id;
    $statusAkun = $mahasiswa->statusAkun();

    // Nilai awal untuk preview (Alpine). old() diutamakan setelah validasi gagal.
    $awal = [
        'nama' => old('nama', $mahasiswa->nama),
        'nim' => old('nim', $mahasiswa->nim),
        'angkatan' => (string) old('angkatan', $mahasiswa->angkatan),
        'kelas' => old('kelas', $mahasiswa->kelas),
        'email' => old('email', $mahasiswa->email),
        'whatsapp' => old('whatsapp', $mahasiswa->whatsapp),
        'buatAkun' => (bool) old('buat_akun', false),
        'anggotaAktif' => $mahasiswa->isAnggotaAktif(),
        'namaFile' => '',
    ];
@endphp

<x-layouts.admin :title="$baru ? 'Tambah Data Mahasiswa' : 'Edit ' . $mahasiswa->nama">
    <div class="mb-8 flex flex-col justify-between gap-4 border-b border-stone-100 pb-6 sm:flex-row sm:items-center">
        <div class="flex items-start gap-4">
            <a href="{{ $baru ? route('admin.mahasiswa.index') : route('admin.mahasiswa.show', $mahasiswa) }}"
                class="flex size-11 shrink-0 items-center justify-center rounded-full border border-stone-300 text-stone-600 transition-colors hover:border-brand-800 hover:text-brand-800"
                aria-label="Kembali">
                <x-ui.icon name="arrow-left" class="size-5" />
            </a>
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-stone-900 sm:text-3xl">
                    {{ $baru ? 'Tambah Data Mahasiswa' : 'Edit Data Mahasiswa' }}</h1>
                <p class="mt-1 text-sm text-stone-600">
                    {{ $baru ? 'Tambahkan data mahasiswa Teknik Informatika ke dalam sistem HIMATIF.' : $mahasiswa->nim . ' · ' . $mahasiswa->nama }}
                </p>
            </div>
        </div>
        <div class="flex shrink-0 gap-2">
            <x-ui.button :href="$baru ? route('admin.mahasiswa.index') : route('admin.mahasiswa.show', $mahasiswa)" variant="outline">Batal</x-ui.button>
            <x-ui.button type="submit" form="form-mahasiswa" icon="save">Simpan Data</x-ui.button>
        </div>
    </div>

    <form id="form-mahasiswa" method="POST" enctype="multipart/form-data"
        action="{{ $baru ? route('admin.mahasiswa.store') : route('admin.mahasiswa.update', $mahasiswa) }}"
        x-data="@js($awal)" class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[1fr_22rem]">
        @csrf
        @unless ($baru)
            @method('PUT')
        @endunless

        <div class="space-y-8 rounded-2xl border border-stone-200 bg-white p-5 shadow-sm sm:p-8">
            {{-- 1. Data mahasiswa --}}
            <section>
                <x-admin.form-section title="Data Mahasiswa" />
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <x-form.input name="nama" label="Nama Lengkap" placeholder="Masukkan nama lengkap"
                        :value="$mahasiswa->nama" x-model="nama" required />
                    <x-form.input name="nim" label="NIM" placeholder="Masukkan NIM" :value="$mahasiswa->nim"
                        inputmode="numeric" x-model="nim" required />
                    <x-form.select name="angkatan" label="Angkatan" placeholder="Pilih angkatan" :options="$angkatans"
                        :value="$mahasiswa->angkatan" x-model="angkatan" required />
                    <x-form.input name="kelas" label="Kelas" placeholder="Contoh: TIF RP 24A" :value="$mahasiswa->kelas"
                        x-model="kelas" required />
                    <x-form.input type="email" name="email" label="Email" placeholder="Masukkan email aktif"
                        :value="$mahasiswa->email" x-model="email" hint="Wajib bila membuat akun; dipakai untuk login." />
                    <x-form.input type="tel" name="whatsapp" label="No. WhatsApp" placeholder="081234567890"
                        :value="$mahasiswa->whatsapp" x-model="whatsapp" />
                </div>
            </section>

            {{-- 2. Data akun --}}
            <section>
                <x-admin.form-section title="Data Akun"
                    subtitle="Opsional. Mahasiswa juga bisa mendaftar sendiri lewat halaman Daftar Akun." />

                @if ($punyaAkun)
                    <div
                        class="flex items-center justify-between gap-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
                        <p>Sudah memiliki akun login: <strong>{{ $mahasiswa->user->email }}</strong>. Password &amp;
                            status akun dikelola di menu Pengguna.</p>
                        <x-ui.badge dot :variant="$statusAkun['badge']">{{ $statusAkun['label'] }}</x-ui.badge>
                    </div>
                @else
                    <label
                        class="mb-5 flex cursor-pointer items-start gap-3 rounded-xl border border-stone-200 p-4 hover:bg-stone-50">
                        <input type="checkbox" name="buat_akun" value="1" x-model="buatAkun"
                            @checked(old('buat_akun'))
                            class="mt-0.5 size-4 shrink-0 rounded border-stone-300 accent-brand-800">
                        <span>
                            <span class="block text-sm font-semibold text-stone-900">Buatkan akun login sekarang</span>
                            <span class="block text-xs text-stone-500">Akun langsung aktif. Email dan password menjadi
                                wajib.</span>
                        </span>
                    </label>

                    <div x-show="buatAkun" class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <x-form.password name="password" label="Password" placeholder="Minimal 8 karakter"
                            autocomplete="new-password" />
                        <x-form.password name="password_confirmation" label="Konfirmasi Password"
                            placeholder="Masukkan kembali password" autocomplete="new-password" />
                    </div>
                @endif
            </section>

            {{-- 3. Verifikasi keanggotaan --}}
            <section>
                <x-admin.form-section title="Verifikasi Keanggotaan"
                    subtitle="Opsional. Sertifikat yang diunggah admin langsung disetujui → keterangan menjadi Anggota Aktif." />

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <label for="sertifikat" @class([
                        'flex min-h-44 cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed bg-white p-6 text-center transition-colors hover:bg-brand-50',
                        'border-red-400' => $errors->has('sertifikat'),
                        'border-brand-700' => !$errors->has('sertifikat'),
                    ])>
                        <x-ui.icon name="document" class="mb-2 size-8 text-brand-700" />
                        <span class="text-sm font-bold text-stone-900">Upload Sertifikat PEKMAT</span>
                        <span class="mt-0.5 mb-3 text-xs text-stone-500" x-show="! namaFile">PDF, JPG, atau PNG. Maks 5
                            MB.</span>
                        <span
                            class="mt-1 mb-3 max-w-full truncate rounded-md bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700"
                            x-show="namaFile" x-text="namaFile" x-cloak></span>
                        <span
                            class="rounded-full bg-brand-100 px-5 py-1.5 text-xs font-semibold text-brand-800">{{ $mahasiswa->punyaSertifikat() ? 'Ganti File' : 'Pilih File' }}</span>
                        <input type="file" id="sertifikat" name="sertifikat" accept=".pdf,.jpg,.jpeg,.png"
                            class="sr-only" x-on:change="namaFile = $event.target.files[0]?.name ?? ''">
                    </label>

                    <div class="rounded-2xl border border-brand-200 bg-brand-50 p-5 text-xs text-stone-700">
                        <p class="mb-2.5 flex items-center gap-2 font-bold tracking-wide text-brand-800 uppercase">
                            <x-ui.icon name="document" class="size-4" /> Sertifikat PEKMAT
                        </p>
                        <ul class="list-disc space-y-1.5 pl-5 marker:text-brand-800">
                            <li>Pastikan sertifikat yang diunggah jelas dan masih terbaca.</li>
                            <li>Format file: PDF, JPG, atau PNG.</li>
                            <li>Ukuran maksimal: 5 MB.</li>
                        </ul>
                        @if ($mahasiswa->punyaSertifikat())
                            <a href="{{ route('admin.mahasiswa.sertifikat', $mahasiswa) }}" target="_blank"
                                class="mt-4 inline-flex items-center gap-1.5 font-semibold text-brand-700 underline">
                                <x-ui.icon name="eye" class="size-4" /> Lihat sertifikat saat ini
                            </a>
                        @endif
                    </div>
                </div>
                @error('sertifikat')
                    <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror

                <label x-show="namaFile" x-cloak
                    class="mt-5 flex cursor-pointer items-start gap-2.5 text-xs leading-snug text-stone-800">
                    <input type="checkbox" name="persetujuan" value="1" @checked(old('persetujuan'))
                        class="mt-0.5 size-4 shrink-0 rounded border-stone-300 accent-brand-800">
                    Saya sudah memeriksa bahwa sertifikat PEKMAT yang dilampirkan sah dan merupakan milik mahasiswa ini.
                </label>
                @error('persetujuan')
                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </section>
        </div>

        {{-- Preview (diperbarui langsung oleh Alpine saat mengetik) --}}
        <aside class="xl:sticky xl:top-5">
            <h2 class="text-lg font-bold text-brand-800">Preview Data Mahasiswa</h2>
            <p class="mb-4 text-xs text-stone-500">Tampilan data yang akan {{ $baru ? 'ditambahkan' : 'disimpan' }}.
            </p>

            <div class="rounded-2xl border border-stone-200 bg-white p-6 shadow-sm">
                <div class="mb-6 text-center">
                    <p class="text-lg font-bold text-stone-900" x-text="nama || 'Nama Mahasiswa'">
                        {{ $awal['nama'] ?: 'Nama Mahasiswa' }}</p>
                    {{-- Ada file baru dari admin, atau sertifikat lama sudah disetujui → Anggota Aktif --}}
                    <span class="mt-2 inline-block" x-show="namaFile || anggotaAktif"
                        @unless ($awal['anggotaAktif']) x-cloak @endunless>
                        <x-ui.badge dot variant="success">Anggota Aktif</x-ui.badge>
                    </span>
                    <span class="mt-2 inline-block" x-show="! (namaFile || anggotaAktif)"
                        @if ($awal['anggotaAktif']) x-cloak @endif>
                        <x-ui.badge dot variant="info">Mahasiswa TIF</x-ui.badge>
                    </span>
                </div>

                <dl class="space-y-3 text-sm">
                    @foreach (['nim' => 'NIM', 'angkatan' => 'Angkatan', 'kelas' => 'Kelas', 'email' => 'Email', 'whatsapp' => 'No. WhatsApp'] as $field => $label)
                        <div class="grid grid-cols-[7rem_auto_1fr] gap-2">
                            <dt class="text-stone-500">{{ $label }}</dt><span class="text-stone-400">:</span>
                            <dd class="min-w-0 truncate font-medium text-stone-900"
                                x-text="{{ $field }} || '–'">{{ $awal[$field] ?: '–' }}</dd>
                        </div>
                    @endforeach
                </dl>

                <dl class="mt-5 space-y-3 border-t border-stone-100 pt-5 text-sm">
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-stone-500">Status Akun</dt>
                        <dd>
                            @if ($punyaAkun)
                                <x-ui.badge :variant="$statusAkun['badge']">{{ $statusAkun['label'] }}</x-ui.badge>
                            @else
                                <span x-show="! buatAkun"><x-ui.badge variant="info">Belum
                                        Terdaftar</x-ui.badge></span>
                                <span x-show="buatAkun" x-cloak><x-ui.badge variant="success">Akan
                                        Dibuat</x-ui.badge></span>
                            @endif
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-stone-500">Sertifikat PEKMAT</dt>
                        <dd>
                            <span x-show="namaFile" x-cloak><x-ui.badge variant="success">Siap
                                    diunggah</x-ui.badge></span>
                            <span x-show="! namaFile">
                                <x-ui.badge
                                    :variant="$mahasiswa->sertifikat_status?->badge() ?? 'neutral'">{{ $mahasiswa->sertifikat_status?->label() ?? 'Belum ada' }}</x-ui.badge>
                            </span>
                        </dd>
                    </div>
                </dl>
            </div>
        </aside>
    </form>
</x-layouts.admin>
