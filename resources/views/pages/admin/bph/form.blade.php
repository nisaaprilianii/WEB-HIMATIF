@php
    $baru = !$pengurus->exists;
    $mahasiswa = $pengurus->mahasiswa ?? $terpilih;

    // Nilai awal untuk Alpine. old() diutamakan setelah validasi gagal.
    $awal = [
        'sumber' => $baru ? old('sumber', 'mahasiswa') : 'tetap',
        'cariUrl' => route('admin.bph.cari-mahasiswa'),
        'query' => '',
        'hasil' => [],
        'buka' => false,
        'memuat' => false,
        'mahasiswaId' => $mahasiswa?->id,
        'mhs' => [
            'nama' => old('nama', $mahasiswa?->nama),
            'nim' => old('nim', $mahasiswa?->nim),
            'angkatan' => (string) old('angkatan', $mahasiswa?->angkatan),
            'kelas' => old('kelas', $mahasiswa?->kelas),
            'email' => old('email', $mahasiswa?->email),
            'whatsapp' => old('whatsapp', $mahasiswa?->whatsapp),
        ],
        'jabatan' => old('jabatan', $pengurus->jabatan?->value),
        'departemen' => (string) old('departemen_id', $pengurus->departemen_id),
        'divisi' => (string) old('divisi_id', $pengurus->divisi_id),
        'periode' => (string) old('periode_id', $pengurus->periode_id),
        'aktif' => (string) (int) old('is_aktif', $pengurus->is_aktif ?? true),
        'fotoUrl' => $pengurus->fotoUrl(),
        'jabatans' => $jabatans,
        'divisis' => $divisiPerDepartemen,
        'departemens' => $departemens->pluck('kode', 'id'),
        'periodes' => $periodes,
    ];
@endphp

<x-layouts.admin :title="$baru ? 'Tambah Data BPH' : 'Edit Data BPH'">
    <div class="mb-8 flex flex-col justify-between gap-4 border-b border-stone-100 pb-6 sm:flex-row sm:items-center">
        <div class="flex items-start gap-4">
            <a href="{{ $baru ? route('admin.bph.index') : route('admin.bph.show', $pengurus) }}" aria-label="Kembali"
                class="flex size-11 shrink-0 items-center justify-center rounded-full border border-stone-300 text-stone-600 transition-colors hover:border-brand-800 hover:text-brand-800">
                <x-ui.icon name="arrow-left" class="size-5" />
            </a>
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-stone-900 sm:text-3xl">
                    {{ $baru ? 'Tambah Data BPH' : 'Edit Data BPH' }}</h1>
                <p class="mt-1 text-sm text-stone-600">
                    {{ $baru ? 'Tambahkan pengurus HIMATIF ke periode kepengurusan.' : $mahasiswa->nim . ' · ' . $mahasiswa->nama }}
                </p>
            </div>
        </div>
        <div class="flex shrink-0 gap-2">
            <x-ui.button :href="$baru ? route('admin.bph.index') : route('admin.bph.show', $pengurus)" variant="outline">Batal</x-ui.button>
            <x-ui.button type="submit" form="form-bph" icon="save">Simpan Data</x-ui.button>
        </div>
    </div>

    <form id="form-bph" method="POST" enctype="multipart/form-data"
        action="{{ $baru ? route('admin.bph.store') : route('admin.bph.update', $pengurus) }}" x-data="{
            ...@js($awal),
            get manual() { return this.sumber === 'manual' },
            get info() { return this.jabatans[this.jabatan] ?? null },
            get daftarDivisi() { return this.divisis[this.departemen] ?? [] },
            pilihSumber(sumber) {
                this.sumber = sumber;
                this.mahasiswaId = null;
                this.mhs = { nama: '', nim: '', angkatan: '', kelas: '', email: '', whatsapp: '' };
            },
            async cari() {
                if (this.query.trim().length < 2) { this.hasil = []; return; }
                this.memuat = true;
                const res = await fetch(this.cariUrl + '?q=' + encodeURIComponent(this.query), { headers: { Accept: 'application/json' } });
                this.hasil = await res.json();
                this.memuat = false;
                this.buka = true;
            },
            pilih(m) {
                this.mahasiswaId = m.id;
                this.mhs = { nama: m.nama, nim: m.nim, angkatan: String(m.angkatan), kelas: m.kelas ?? '', email: m.email ?? '', whatsapp: m.whatsapp ?? '' };
                this.query = m.nim + ' — ' + m.nama;
                this.buka = false;
            },
            gantiFoto(event) {
                const file = event.target.files[0];
                if (file) this.fotoUrl = URL.createObjectURL(file);
            },
        }"
        class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[1fr_22rem]">
        @csrf
        @unless ($baru)
            @method('PUT')
        @endunless
        <input type="hidden" name="sumber" x-bind:value="sumber"
            @unless ($baru) disabled @endunless>
        <input type="hidden" name="mahasiswa_id" x-bind:value="mahasiswaId ?? ''"
            @unless ($baru) disabled @endunless>

        <div class="space-y-8 rounded-2xl border border-stone-200 bg-white p-5 shadow-sm sm:p-8">
            @if ($baru)
                {{-- 1. Sumber data --}}
                <section>
                    <x-admin.form-section title="Pilih Sumber Data"
                        subtitle="Ambil dari Data Mahasiswa yang sudah ada, atau isi manual bila belum terdaftar." />
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        @foreach ([
        'mahasiswa' => ['user-group', 'Pilih dari Data Mahasiswa', 'Ambil data dari mahasiswa yang sudah terdaftar.'],
        'manual' => ['pencil', 'Input Manual', 'Isi data secara manual. Mahasiswa otomatis ditambahkan ke Data Mahasiswa.'],
    ] as $nilai => [$ikon, $judul, $teks])
                            <label
                                class="flex cursor-pointer items-center gap-4 rounded-xl border p-4 transition-colors"
                                x-bind:class="sumber === @js($nilai) ?
                                    'border-brand-800 bg-brand-50 ring-1 ring-brand-800' :
                                    'border-stone-200 hover:bg-stone-50'">
                                <input type="radio" value="{{ $nilai }}"
                                    x-bind:checked="sumber === @js($nilai)"
                                    x-on:change="pilihSumber(@js($nilai))"
                                    class="size-5 shrink-0 accent-brand-800" @checked($awal['sumber'] === $nilai)>
                                <x-ui.icon :name="$ikon" class="size-7 shrink-0 text-brand-800" />
                                <span>
                                    <span class="block text-sm font-bold text-brand-800">{{ $judul }}</span>
                                    <span class="block text-xs text-stone-600">{{ $teks }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </section>

                {{-- 2. Cari mahasiswa --}}
                <section x-show="! manual" @if ($awal['sumber'] === 'manual') x-cloak @endif>
                    <x-admin.form-section title="Data Mahasiswa"
                        subtitle="Cari dan pilih mahasiswa untuk mengisi data secara otomatis." />
                    <div class="relative" x-on:click.outside="buka = false">
                        <label for="cari-mahasiswa" class="mb-1.5 block text-sm font-semibold text-stone-900">Cari
                            Mahasiswa <span class="text-brand-500">*</span></label>
                        <div class="relative">
                            <x-ui.icon name="search"
                                class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-brand-700" />
                            <input type="search" id="cari-mahasiswa" x-model="query" x-on:input.debounce.300ms="cari()"
                                x-on:focus="hasil.length && (buka = true)"
                                placeholder="Ketik minimal 2 huruf nama atau NIM..." autocomplete="off"
                                @if ($errors->has('mahasiswa_id')) aria-invalid="true" @endif class="form-control pl-10"
                                value="{{ $mahasiswa ? $mahasiswa->nim . ' — ' . $mahasiswa->nama : '' }}"
                                x-init="query = $el.value">
                        </div>
                        <ul x-show="buka" x-cloak
                            class="absolute z-20 mt-1 max-h-72 w-full overflow-y-auto rounded-xl border border-stone-200 bg-white py-1 shadow-xl">
                            <template x-for="m in hasil" :key="m.id">
                                <li>
                                    <button type="button" x-on:click="pilih(m)"
                                        class="flex w-full items-center justify-between gap-3 px-4 py-2.5 text-left text-sm hover:bg-brand-50">
                                        <span class="font-semibold text-stone-900" x-text="m.nama"></span>
                                        <span class="text-xs text-stone-500 tabular-nums"
                                            x-text="m.nim + ' · ' + m.angkatan"></span>
                                    </button>
                                </li>
                            </template>
                            <li x-show="! hasil.length" class="px-4 py-3 text-sm text-stone-500">Tidak ditemukan. Pakai
                                "Input Manual" bila belum terdaftar.</li>
                        </ul>
                        @error('mahasiswa_id')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <p
                        class="mt-3 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-center text-sm font-medium text-blue-800">
                        Setelah memilih mahasiswa, data akan otomatis terisi pada form di bawah.
                    </p>
                </section>
            @endif

            {{-- 3. Informasi mahasiswa (+ foto) --}}
            <section>
                <x-admin.form-section title="Informasi Mahasiswa" :subtitle="$baru
                    ? 'Terisi otomatis dari Data Mahasiswa. Bila memilih Input Manual, isi sendiri.'
                    : 'Data mahasiswa diubah lewat menu Data Mahasiswa.'" />
                <div class="grid grid-cols-1 gap-5 md:grid-cols-[11rem_1fr]">
                    <div class="flex flex-col items-center rounded-2xl border border-stone-200 p-4 text-center">
                        <span
                            class="mb-3 flex size-24 items-center justify-center overflow-hidden rounded-full bg-stone-100 text-stone-400">
                            <img x-show="fotoUrl" x-bind:src="fotoUrl" alt=""
                                class="size-full object-cover" @unless ($awal['fotoUrl']) x-cloak @endunless
                                @if ($awal['fotoUrl']) src="{{ $awal['fotoUrl'] }}" @endif>
                            <x-ui.icon name="user" class="size-12" x-show="! fotoUrl" />
                        </span>
                        <label for="foto"
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-brand-100 px-3 py-1.5 text-xs font-semibold text-brand-800 hover:bg-brand-200">
                            <x-ui.icon name="upload" class="size-3.5" /> Unggah Foto
                        </label>
                        <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp"
                            class="sr-only" x-on:change="gantiFoto($event)">
                        <p class="mt-2 text-[11px] text-stone-500">JPG, PNG, WEBP. Maks 2 MB.</p>
                        @error('foto')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                        @if (!$baru && $pengurus->foto)
                            <label class="mt-2 flex items-center gap-1.5 text-xs text-stone-600">
                                <input type="checkbox" name="hapus_foto" value="1" class="accent-brand-800"> Hapus
                                foto
                            </label>
                        @endif
                    </div>

                    {{-- Input manual: aktif & dikirim. Selain itu: hanya tampilan (disabled = tidak ikut terkirim). --}}
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        @foreach ([
        'nama' => ['Nama Lengkap', 'text', 'Masukkan nama lengkap'],
        'nim' => ['NIM', 'text', 'Masukkan NIM'],
        'kelas' => ['Kelas', 'text', 'Contoh: TIF RP 24A'],
        'email' => ['Email', 'email', 'Masukkan email'],
        'whatsapp' => ['Nomor WhatsApp', 'tel', '081234567890'],
    ] as $field => [$label, $type, $placeholder])
                            <x-form.input :name="$field" :type="$type" :label="$label" :placeholder="$placeholder"
                                required x-model="mhs.{{ $field }}" x-bind:disabled="!manual"
                                class="disabled:bg-stone-50 disabled:text-stone-700" />
                            @if ($field === 'nim')
                                <x-form.select name="angkatan" label="Angkatan" placeholder="Pilih angkatan"
                                    :options="$angkatans" required x-model="mhs.angkatan" x-bind:disabled="!manual"
                                    class="disabled:bg-stone-50 disabled:text-stone-700" />
                            @endif
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- 4. Kepengurusan --}}
            <section>
                <x-admin.form-section title="Data Kepengurusan"
                    subtitle="Lengkapi jabatan, departemen, divisi, periode, dan status." />
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <x-form.select name="jabatan" label="Jabatan" placeholder="Pilih jabatan" :options="App\Enums\Jabatan::options()"
                        required x-model="jabatan" />

                    <div x-show="info && ! info.inti" @if (!$pengurus->jabatan || $pengurus->jabatan->isInti()) x-cloak @endif>
                        <x-form.select name="departemen_id" label="Departemen" placeholder="Pilih departemen"
                            :options="$departemens->pluck('kode', 'id')" x-model="departemen" x-on:change="divisi = ''" />
                    </div>

                    <div x-show="info && info.divisi" @unless ($pengurus->jabatan?->bolehDivisi()) x-cloak @endunless>
                        <label for="divisi_id" class="mb-1.5 block text-sm font-semibold text-stone-900">
                            Divisi <span class="font-normal text-stone-500"
                                x-text="jabatan === 'kepala_divisi' ? '' : '(jika ada)'"></span>
                        </label>
                        <div class="relative">
                            <select id="divisi_id" name="divisi_id" class="form-control appearance-none pr-10"
                                x-model="divisi" @if ($errors->has('divisi_id')) aria-invalid="true" @endif>
                                <option value="">– Tanpa divisi –</option>
                                <template x-for="d in daftarDivisi" :key="d.id">
                                    <option x-bind:value="d.id" x-text="d.nama"
                                        x-bind:selected="String(d.id) === divisi"></option>
                                </template>
                            </select>
                            <x-ui.icon name="chevron-down"
                                class="pointer-events-none absolute top-1/2 right-3.5 size-4 -translate-y-1/2 text-stone-500" />
                        </div>
                        <p x-show="departemen && ! daftarDivisi.length" class="mt-1.5 text-xs text-stone-500">
                            Departemen ini belum punya divisi.</p>
                        @error('divisi_id')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <x-form.select name="periode_id" label="Periode" placeholder="Pilih periode" :options="$periodes"
                        required x-model="periode" />

                    <fieldset class="sm:col-span-2">
                        <legend class="mb-1.5 block text-sm font-semibold text-stone-900">Status <span
                                class="text-brand-500">*</span></legend>
                        <div class="flex gap-6 pt-2">
                            @foreach (['1' => 'Aktif', '0' => 'Tidak Aktif'] as $nilai => $label)
                                <label
                                    class="flex cursor-pointer items-center gap-2 text-sm font-semibold text-stone-900">
                                    <input type="radio" name="is_aktif" value="{{ $nilai }}"
                                        x-model="aktif" class="size-4 accent-brand-800" @checked($awal['aktif'] === (string) $nilai)>
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                        <p class="mt-1.5 text-xs text-stone-500">"Tidak Aktif" untuk pengurus yang mundur/diganti di
                            tengah periode. Ia kehilangan akses dashboard.</p>
                    </fieldset>
                </div>
            </section>
        </div>

        {{-- Preview --}}
        <aside class="rounded-2xl bg-brand-50 p-5 xl:sticky xl:top-5">
            <h2 class="text-lg font-bold text-brand-800">Preview Data BPH</h2>
            <p class="mb-4 text-xs text-stone-500">Tampilan data yang akan {{ $baru ? 'ditambahkan' : 'disimpan' }}.
            </p>

            <div class="rounded-2xl border border-stone-200 bg-white p-6 shadow-sm">
                <div class="mb-6 text-center">
                    <span
                        class="mx-auto mb-3 flex size-16 items-center justify-center overflow-hidden rounded-full bg-stone-100 text-stone-400">
                        <img x-show="fotoUrl" x-bind:src="fotoUrl" alt=""
                            class="size-full object-cover" x-cloak>
                        <x-ui.icon name="user" class="size-8" x-show="! fotoUrl" />
                    </span>
                    <p class="text-lg font-bold text-stone-900" x-text="mhs.nama || 'Nama Mahasiswa'">
                        {{ $awal['mhs']['nama'] ?: 'Nama Mahasiswa' }}</p>
                    <span
                        class="mt-2 inline-block rounded-md bg-brand-100 px-3 py-1 text-xs font-semibold text-brand-800"
                        x-text="info?.label ?? 'Jabatan'">{{ $pengurus->jabatan?->label() ?? 'Jabatan' }}</span>
                </div>

                <dl class="space-y-2.5 text-sm">
                    @foreach (['nim' => 'NIM', 'angkatan' => 'Angkatan', 'kelas' => 'Kelas', 'email' => 'Email', 'whatsapp' => 'No. WhatsApp'] as $field => $label)
                        <div class="grid grid-cols-[6.5rem_auto_1fr] gap-2">
                            <dt class="text-stone-500">{{ $label }}</dt><span class="text-stone-400">:</span>
                            <dd class="min-w-0 truncate font-medium text-stone-900"
                                x-text="mhs.{{ $field }} || '–'">{{ $awal['mhs'][$field] ?: '–' }}</dd>
                        </div>
                    @endforeach
                </dl>

                <dl class="mt-5 space-y-2.5 border-t border-stone-100 pt-5 text-sm">
                    <div class="grid grid-cols-[6.5rem_auto_1fr] gap-2">
                        <dt class="text-stone-500">Departemen</dt><span class="text-stone-400">:</span>
                        <dd class="font-medium text-stone-900"
                            x-text="info?.inti ? '–' : (departemens[departemen] ?? '–')">–</dd>
                    </div>
                    <div class="grid grid-cols-[6.5rem_auto_1fr] gap-2">
                        <dt class="text-stone-500">Divisi</dt><span class="text-stone-400">:</span>
                        <dd class="font-medium text-stone-900"
                            x-text="daftarDivisi.find(d => String(d.id) === divisi)?.nama ?? '–'">–</dd>
                    </div>
                    <div class="grid grid-cols-[6.5rem_auto_1fr] gap-2">
                        <dt class="text-stone-500">Periode</dt><span class="text-stone-400">:</span>
                        <dd class="font-medium text-stone-900" x-text="periodes[periode] ?? '–'">
                            {{ $periodes[$awal['periode']] ?? '–' }}</dd>
                    </div>
                    <div class="flex items-center gap-2">
                        <dt class="w-26 text-stone-500">Status</dt><span class="text-stone-400">:</span>
                        <dd>
                            <span x-show="aktif === '1'"><x-ui.badge dot variant="success">Aktif</x-ui.badge></span>
                            <span x-show="aktif !== '1'" x-cloak><x-ui.badge dot variant="neutral">Tidak
                                    Aktif</x-ui.badge></span>
                        </dd>
                    </div>
                </dl>
            </div>
        </aside>
    </form>
</x-layouts.admin>
