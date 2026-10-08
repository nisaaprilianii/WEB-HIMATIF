@php
    use App\Enums\StatusBerita;
    use App\Models\Materi;

    $baru = !$materi->exists;

    // Nilai awal untuk Alpine (preview & semester otomatis). old() diutamakan setelah validasi gagal.
    $awal = [
        'mk' => (string) old('mata_kuliah_id', $materi->mata_kuliah_id),
        'judul' => old('judul', $materi->judul),
        'tahun' => old('tahun_ajaran', $materi->tahun_ajaran),
        'dosen' => old('dosen', $materi->dosen),
        'deskripsi' => old('deskripsi', $materi->deskripsi),
        'status' => old('status', $materi->status?->value),
        'namaFile' => $materi->file_nama,
        'tipeFile' => $materi->file_tipe,
        'ukuranFile' => $materi->exists ? $materi->ukuranTampil() : null,
        'adaFileBaru' => false,
        'infoMk' => $infoMataKuliah,
    ];
@endphp

<x-layouts.admin :title="$baru ? 'Tambah Data Materi' : 'Edit Materi'">
    <div class="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div class="flex items-start gap-4">
            <a href="{{ route('admin.materi.index') }}" aria-label="Kembali"
                class="flex size-11 shrink-0 items-center justify-center rounded-full border border-stone-300 text-stone-600 transition-colors hover:border-brand-800 hover:text-brand-800">
                <x-ui.icon name="arrow-left" class="size-5" />
            </a>
            <div>
                <p class="text-xs font-semibold tracking-wide text-stone-500 uppercase">Akademik · Repositori</p>
                <h1 class="text-2xl font-extrabold tracking-tight text-stone-900 sm:text-3xl">
                    {{ $baru ? 'Tambah Data Materi' : 'Edit Data Materi' }}</h1>
                <p class="mt-1 text-sm text-stone-600">Tambahkan materi perkuliahan yang akan ditampilkan pada website
                    HIMATIF.</p>
            </div>
        </div>
        <div class="flex shrink-0 gap-2">
            <x-ui.button :href="route('admin.materi.index')" variant="outline">Batal</x-ui.button>
            <x-ui.button type="submit" form="form-materi" icon="save">Simpan Materi</x-ui.button>
        </div>
    </div>

    @if ($mataKuliahs->isEmpty())
        <p
            class="mb-6 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <x-ui.icon name="exclamation-circle" class="mt-0.5 size-5" />
            <span>Belum ada mata kuliah. <a href="{{ route('admin.mata-kuliah.index') }}"
                    class="font-semibold underline">Tambahkan mata kuliah</a> terlebih dahulu.</span>
        </p>
    @endif

    <form id="form-materi" method="POST" enctype="multipart/form-data"
        action="{{ $baru ? route('admin.materi.store') : route('admin.materi.update', $materi) }}"
        x-data="{
            ...@js($awal),
            get infoMataKuliah() { return this.infoMk[this.mk] ?? null },
            pilihFile(file) {
                if (!file) return;
                this.namaFile = file.name;
                this.tipeFile = file.name.split('.').pop().toLowerCase();
                this.ukuranFile = file.size < 1048576 ? Math.ceil(file.size / 1024) + ' KB' : (file.size / 1048576).toFixed(1) + ' MB';
                this.adaFileBaru = true;
            },
            lepasFile(event) {
                const file = event.dataTransfer.files[0];
                if (!file) return;
                const transfer = new DataTransfer();
                transfer.items.add(file);
                this.$refs.file.files = transfer.files; // masukkan file yang diseret ke <input type=file>
                this.pilihFile(file);
            },
        }" class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[1fr_22rem]">
        @csrf
        @unless ($baru)
            @method('PUT')
        @endunless

        <div class="space-y-7 rounded-2xl border border-stone-200 bg-white p-5 shadow-sm sm:p-8">
            <div class="flex items-center justify-between gap-3">
                <h2 class="flex items-center gap-2.5 text-lg font-bold text-brand-800">
                    <span class="h-6 w-1.5 rounded-full bg-brand-800"></span> Informasi Materi
                </h2>
                <p class="text-xs text-stone-500"><span class="text-brand-500">*</span> Menandakan kolom wajib diisi</p>
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-form.select name="mata_kuliah_id" label="Mata Kuliah" placeholder="Pilih mata kuliah..." required
                    x-model="mk" :options="$mataKuliahs->pluck('nama', 'id')" :value="$materi->mata_kuliah_id" />
                <x-form.input name="judul" label="Judul Materi" placeholder="Masukkan judul materi" maxlength="150"
                    required x-model="judul" :value="$materi->judul" />
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                {{-- Semester tidak diisi: mengikuti mata kuliah, supaya tidak ada "Struktur Data — Semester 5" --}}
                <div>
                    <p class="mb-1.5 block text-sm font-semibold text-stone-900">Semester</p>
                    <p class="form-control bg-stone-50 text-stone-700"
                        x-text="infoMataKuliah ? 'Semester ' + infoMataKuliah.semester : 'Ikut mata kuliah'">Ikut mata
                        kuliah</p>
                </div>
                <x-form.select name="tahun_ajaran" label="Tahun Akademik" required x-model="tahun" :options="array_combine($tahuns, $tahuns)"
                    :value="$materi->tahun_ajaran" />
                <x-form.input name="dosen" label="Dosen Pengampu" placeholder="Masukkan nama dosen" maxlength="100"
                    x-model="dosen" :value="$materi->dosen" />
            </div>

            <div>
                <x-form.textarea name="deskripsi" label="Deskripsi Materi" rows="4" maxlength="500" required
                    x-model="deskripsi" :value="$materi->deskripsi"
                    placeholder="Tulis deskripsi singkat mengenai materi yang akan ditampilkan pada halaman pengguna..." />
                <p class="mt-1 flex justify-between text-xs text-stone-500">
                    <span>Ringkasan silabus, topik bahasan, atau capaian pembelajaran.</span>
                    <span><span x-text="(deskripsi ?? '').length">{{ mb_strlen((string) $awal['deskripsi']) }}</span> /
                        500</span>
                </p>
            </div>

            {{-- File --}}
            <div class="border-t border-stone-100 pt-7">
                <p class="mb-2 block text-sm font-semibold text-stone-900">File Materi @if ($baru)
                        <span class="text-brand-500">*</span>
                    @endif
                </p>
                <label for="file" x-on:dragover.prevent x-on:drop.prevent="lepasFile($event)"
                    @class([
                        'flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed bg-stone-50 p-8 text-center transition-colors hover:bg-brand-50',
                        'border-red-400' => $errors->has('file'),
                        'border-stone-300' => !$errors->has('file'),
                    ])>
                    <span
                        class="mb-3 flex size-14 items-center justify-center rounded-2xl bg-brand-100 text-brand-800"><x-ui.icon
                            name="upload" class="size-7" /></span>
                    <span class="text-base font-bold text-stone-900">Klik atau seret file ke sini untuk
                        mengunggah</span>
                    <span class="mt-1 text-sm text-stone-500">Format yang diterima: <strong>PDF, PPT, PPTX</strong> ·
                        Maksimal <strong>20 MB</strong></span>
                    <span
                        class="mt-3 max-w-full truncate rounded-md bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700"
                        x-show="namaFile" x-cloak>
                        <span x-text="adaFileBaru ? 'Akan diunggah: ' : 'File saat ini: '"></span><span
                            x-text="namaFile"></span> (<span x-text="ukuranFile"></span>)
                    </span>
                    <span
                        class="mt-4 inline-flex items-center gap-1.5 rounded-lg bg-brand-100 px-4 py-2 text-sm font-semibold text-brand-800">
                        <x-ui.icon name="document" class="size-4" />
                        {{ $baru ? 'Pilih File dari Perangkat' : 'Ganti File' }}
                    </span>
                    <input type="file" id="file" name="file" accept=".pdf,.ppt,.pptx" class="sr-only"
                        x-ref="file" x-on:change="pilihFile($event.target.files[0])"
                        @if ($baru) required @endif>
                </label>
                @error('file')
                    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
                @unless ($baru)
                    <p class="mt-1.5 text-xs text-stone-500">Kosongkan bila file tidak diganti. File lama otomatis dihapus
                        bila diganti.</p>
                @endunless
            </div>

            {{-- Status --}}
            <fieldset>
                <legend class="mb-2 block text-sm font-semibold text-stone-900">Status Materi <span
                        class="text-brand-500">*</span></legend>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @foreach ([
        StatusBerita::Draft->value => ['Simpan sebagai Draft', 'Materi hanya terlihat oleh admin di dashboard.', 'bg-amber-400'],
        StatusBerita::Terbit->value => ['Terbitkan (Published)', 'Langsung tayang pada portal publik mahasiswa.', 'bg-emerald-500'],
    ] as $nilai => [$judul, $teks, $titik])
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition-colors"
                            x-bind:class="status === @js($nilai) ? 'border-brand-800 bg-brand-50' :
                                'border-stone-200 bg-stone-50 hover:bg-white'">
                            <input type="radio" name="status" value="{{ $nilai }}" x-model="status"
                                class="mt-1 size-4 shrink-0 accent-brand-800" @checked($awal['status'] === $nilai)>
                            <span>
                                <span class="flex items-center gap-2 text-sm font-bold text-stone-900"><span
                                        class="size-2 rounded-full {{ $titik }}"></span>
                                    {{ $judul }}</span>
                                <span class="mt-0.5 block text-xs text-stone-600">{{ $teks }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('status')
                    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </fieldset>
        </div>

        {{-- Preview --}}
        <aside class="space-y-4 xl:sticky xl:top-5">
            <div>
                <h2 class="text-lg font-bold text-stone-900">Preview Materi</h2>
                <p class="text-xs text-stone-500">Tampilan kartu materi pada halaman publik mahasiswa.</p>
            </div>

            <article class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm">
                <div class="relative flex h-40 flex-col items-center justify-center bg-stone-100 text-center">
                    <span
                        class="absolute top-3 left-3 inline-flex items-center gap-1.5 rounded-full bg-white px-2.5 py-0.5 text-xs font-semibold"
                        x-bind:class="status === 'terbit' ? 'text-emerald-700' : 'text-amber-700'">
                        <span class="size-1.5 rounded-full"
                            x-bind:class="status === 'terbit' ? 'bg-emerald-500' : 'bg-amber-400'"></span>
                        <span
                            x-text="status === 'terbit' ? 'Published' : 'Draft'">{{ $awal['status'] === 'terbit' ? 'Published' : 'Draft' }}</span>
                    </span>
                    <span
                        class="absolute top-3 right-3 rounded-md bg-white px-2 py-0.5 text-xs font-bold text-brand-800 uppercase"
                        x-text="tipeFile || 'PDF'">{{ $awal['tipeFile'] ?: 'PDF' }}</span>
                    <x-ui.icon name="document" class="mb-2 size-9 text-stone-400" />
                    <p class="text-base font-bold text-stone-500">File Dokumen</p>
                    <p class="text-xs text-stone-500" x-text="namaFile ? ukuranFile : 'Belum ada file diunggah'">
                        {{ $awal['namaFile'] ? $awal['ukuranFile'] : 'Belum ada file diunggah' }}</p>
                </div>
                <div class="p-5">
                    <div class="mb-2 flex flex-wrap items-center justify-between gap-2 text-xs">
                        <span class="rounded-full bg-brand-100 px-2.5 py-0.5 font-semibold text-brand-800"
                            x-text="infoMataKuliah?.nama ?? 'Nama Mata Kuliah'">Nama Mata Kuliah</span>
                        <span class="text-stone-500">Smt <span x-text="infoMataKuliah?.semester ?? '-'">-</span> ·
                            <span x-text="tahun">{{ $awal['tahun'] }}</span></span>
                    </div>
                    <h3 class="mb-2 text-lg font-bold text-stone-900" x-text="judul || 'Judul Materi Perkuliahan'">
                        {{ $awal['judul'] ?: 'Judul Materi Perkuliahan' }}</h3>
                    <p class="mb-3 flex items-center gap-1.5 text-sm text-stone-700">
                        <x-ui.icon name="user" class="size-4 text-brand-700" /> Dosen: <span
                            x-text="dosen || 'Belum ditentukan'">{{ $awal['dosen'] ?: 'Belum ditentukan' }}</span>
                    </p>
                    <p class="mb-4 line-clamp-3 text-sm text-stone-600"
                        x-text="deskripsi || 'Deskripsi singkat materi perkuliahan akan ditampilkan di area ini.'">
                        {{ $awal['deskripsi'] ?: 'Deskripsi singkat materi perkuliahan akan ditampilkan di area ini.' }}
                    </p>
                    <div class="grid grid-cols-2 gap-2">
                        <span
                            class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-brand-800 py-2 text-sm font-semibold text-white"><x-ui.icon
                                name="download" class="size-4" /> Download</span>
                        <span
                            class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-stone-100 py-2 text-sm font-semibold text-stone-700"><x-ui.icon
                                name="eye" class="size-4" /> Lihat</span>
                    </div>
                </div>
            </article>

            <div class="flex items-start gap-3 rounded-2xl border border-stone-200 bg-white p-4">
                <x-ui.icon name="shield-check" class="mt-0.5 size-5 text-brand-700" />
                <div class="text-sm">
                    <p class="font-semibold text-stone-900">Verifikasi Modul Akademik</p>
                    <p class="text-stone-600">Pastikan file tidak mengandung hak cipta terlarang dan sesuai standar
                        kurikulum HIMATIF.</p>
                </div>
            </div>
        </aside>
    </form>
</x-layouts.admin>
