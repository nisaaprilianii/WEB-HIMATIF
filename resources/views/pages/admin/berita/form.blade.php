@php
    use App\Enums\StatusBerita;

    $baru = !$berita->exists;

    // Nilai awal untuk Alpine (preview). old() diutamakan setelah validasi gagal.
    $awal = [
        'judul' => old('judul', $berita->judul),
        'kategori' => old('kategori', $berita->kategori),
        'ringkasan' => old('ringkasan', $berita->ringkasan),
        'tanggal' => old('diterbitkan_at', $berita->diterbitkan_at?->format('Y-m-d\TH:i')),
        'status' => old('status', $berita->status?->value),
        'thumbUrl' => $berita->exists ? $berita->thumbnailUrl() : null,
        'thumbLama' => $berita->exists ? $berita->thumbnailUrl() : null,
        'namaFile' => '',
    ];
@endphp

<x-layouts.admin :title="$baru ? 'Tambah Data Berita' : 'Edit Berita'">
    <div class="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div class="flex items-start gap-4">
            <a href="{{ route('admin.berita.index') }}" aria-label="Kembali"
                class="flex size-11 shrink-0 items-center justify-center rounded-full border border-stone-300 text-stone-600 transition-colors hover:border-brand-800 hover:text-brand-800">
                <x-ui.icon name="arrow-left" class="size-5" />
            </a>
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-stone-900 sm:text-3xl">
                    {{ $baru ? 'Tambah Data Berita' : 'Edit Data Berita' }}</h1>
                <p class="mt-1 text-sm text-stone-600">Tambahkan berita dan informasi yang akan ditampilkan pada website
                    HIMATIF.</p>
            </div>
        </div>
        <div class="flex shrink-0 gap-2">
            <x-ui.button :href="route('admin.berita.index')" variant="outline">Batal</x-ui.button>
            <x-ui.button type="submit" form="form-berita" icon="save">Simpan Berita</x-ui.button>
        </div>
    </div>

    <form id="form-berita" method="POST" enctype="multipart/form-data"
        action="{{ $baru ? route('admin.berita.store') : route('admin.berita.update', $berita) }}"
        x-data="{
            ...@js($awal),
            pilihThumbnail(event) {
                const file = event.target.files[0];
                this.namaFile = file?.name ?? '';
                this.thumbUrl = file ? URL.createObjectURL(file) : this.thumbLama;
            },
            batalThumbnail() {
                this.$refs.thumbnail.value = '';
                this.namaFile = '';
                this.thumbUrl = this.thumbLama;
            },
            get tanggalTampil() {
                if (!this.tanggal) return 'Tanggal Publish';
                return new Date(this.tanggal).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });
            },
        }" class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[1fr_22rem]">
        @csrf
        @unless ($baru)
            @method('PUT')
        @endunless

        <div class="space-y-7 rounded-2xl border border-stone-200 bg-white p-5 shadow-sm sm:p-8">
            <x-form.input name="judul" label="Judul Berita" placeholder="Masukkan judul berita..." :value="$berita->judul"
                x-model="judul" required maxlength="255" />

            {{-- Kategori: radio yang tampil sebagai pill --}}
            <fieldset>
                <legend class="mb-2 block text-sm font-semibold text-stone-900">Kategori <span
                        class="text-brand-500">*</span></legend>
                <div class="flex flex-wrap gap-2.5">
                    @foreach (config('himatif.kategori_berita') as $kategori)
                        <label class="cursor-pointer">
                            <input type="radio" name="kategori" value="{{ $kategori }}" x-model="kategori"
                                class="peer sr-only" @checked($awal['kategori'] === $kategori)>
                            <span
                                class="inline-block rounded-full border border-brand-800 px-5 py-1.5 text-sm font-semibold text-brand-800 transition-colors peer-checked:bg-brand-800 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500">
                                {{ $kategori }}
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('kategori')
                    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </fieldset>

            {{-- Thumbnail --}}
            <div>
                <p class="mb-2 block text-sm font-semibold text-stone-900">Thumbnail Berita <span
                        class="text-brand-500">*</span></p>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <label for="thumbnail" @class([
                        'flex min-h-52 cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed p-6 text-center transition-colors hover:bg-brand-50',
                        'border-red-400' => $errors->has('thumbnail'),
                        'border-stone-300' => !$errors->has('thumbnail'),
                    ])>
                        <x-ui.icon name="upload" class="mb-2 size-8 text-brand-800" />
                        <span class="text-sm font-bold text-stone-900">Klik untuk mengunggah gambar</span>
                        <span class="mt-1 text-xs text-stone-500">JPG, PNG, WEBP (Maks. 2 MB)</span>
                        <span class="text-xs text-stone-500">Disarankan ukuran 1920 × 1080 px</span>
                        <span
                            class="mt-3 max-w-full truncate rounded-md bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700"
                            x-show="namaFile" x-text="namaFile" x-cloak></span>
                        <span
                            class="mt-3 inline-flex items-center gap-1.5 rounded-lg bg-brand-100 px-4 py-1.5 text-xs font-semibold text-brand-800"
                            x-show="! namaFile">
                            <x-ui.icon name="upload" class="size-3.5" /> {{ $baru ? 'Pilih Gambar' : 'Ganti Gambar' }}
                        </span>
                        <input type="file" id="thumbnail" name="thumbnail" accept="image/jpeg,image/png,image/webp"
                            class="sr-only" x-ref="thumbnail" x-on:change="pilihThumbnail($event)"
                            @if ($baru) required @endif>
                    </label>

                    <div
                        class="relative flex min-h-52 items-center justify-center overflow-hidden rounded-2xl border border-stone-200 bg-stone-50">
                        <img x-show="thumbUrl" x-bind:src="thumbUrl" alt=""
                            class="absolute inset-0 size-full object-cover"
                            @if ($awal['thumbUrl']) src="{{ $awal['thumbUrl'] }}" @else x-cloak @endif>
                        <span x-show="! thumbUrl" class="text-sm font-bold tracking-widest text-stone-500">PREVIEW
                            GAMBAR</span>
                        {{-- Membatalkan file yang baru dipilih (gambar lama tetap dipakai saat edit). --}}
                        <button type="button" x-show="namaFile" x-cloak x-on:click="batalThumbnail()"
                            aria-label="Batalkan gambar"
                            class="absolute top-3 right-3 rounded-lg bg-white/90 p-1.5 text-red-600 shadow hover:bg-white">
                            <x-ui.icon name="trash" class="size-5" />
                        </button>
                    </div>
                </div>
                @error('thumbnail')
                    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-form.input type="datetime-local" name="diterbitkan_at" label="Tanggal Publish" :value="$awal['tanggal']"
                    x-model="tanggal" required
                    hint="Tanggal di masa depan = berita terjadwal, tampil otomatis pada waktunya." />

                <fieldset>
                    <legend class="mb-1.5 block text-sm font-semibold text-stone-900">Status <span
                            class="text-brand-500">*</span></legend>
                    <div class="flex gap-6 pt-2.5">
                        @foreach (StatusBerita::cases() as $status)
                            <label class="flex cursor-pointer items-center gap-2 text-sm font-semibold text-stone-900">
                                <input type="radio" name="status" value="{{ $status->value }}" x-model="status"
                                    class="size-4 accent-brand-800" @checked($awal['status'] === $status->value)>
                                {{ $status->label() }}
                            </label>
                        @endforeach
                    </div>
                    @error('status')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </fieldset>
            </div>

            <div>
                <x-form.textarea name="ringkasan" label="Ringkasan Berita" rows="3" maxlength="200"
                    :value="$berita->ringkasan" x-model="ringkasan" required
                    placeholder="Tulis ringkasan berita yang akan tampil pada kartu berita di beranda..." />
                <p class="mt-1 text-right text-xs text-stone-500"><span
                        x-text="(ringkasan ?? '').length">{{ mb_strlen((string) $awal['ringkasan']) }}</span>/200</p>
            </div>

            {{-- Isi berita: Trix menulis HTML ke input tersembunyi #konten --}}
            <div>
                <label for="konten-editor" class="mb-1.5 block text-sm font-semibold text-stone-900">Isi Berita <span
                        class="text-brand-500">*</span></label>
                <input type="hidden" id="konten" name="konten" value="{{ old('konten', $berita->konten) }}">
                <trix-editor id="konten-editor" input="konten" class="trix-content"
                    placeholder="Tulis isi berita secara lengkap..."
                    data-upload-url="{{ route('admin.berita.gambar') }}"
                    @if ($errors->has('konten')) aria-invalid="true" @endif></trix-editor>
                <p class="mt-1.5 text-xs text-stone-500">Gambar bisa diseret ke editor atau lewat tombol 📎
                    (JPG/PNG/WEBP, maks 2 MB).</p>
                @error('konten')
                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- Preview kartu berita --}}
        <aside class="xl:sticky xl:top-5">
            <h2 class="text-lg font-bold text-stone-900">Preview Berita</h2>
            <p class="mb-4 text-xs text-stone-500">Tampilan kartu berita pada halaman publik.</p>

            <article class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm">
                <div class="relative flex aspect-video items-center justify-center bg-stone-100">
                    <img x-show="thumbUrl" x-bind:src="thumbUrl" alt=""
                        class="absolute inset-0 size-full object-cover"
                        @if ($awal['thumbUrl']) src="{{ $awal['thumbUrl'] }}" @else x-cloak @endif>
                    <span x-show="! thumbUrl" class="text-sm font-bold text-stone-500">Foto Berita</span>
                </div>
                <div class="p-5">
                    <div class="mb-3 flex flex-wrap items-center gap-3 text-xs font-semibold text-stone-600">
                        <span
                            class="rounded-md bg-brand-500 px-2.5 py-0.5 text-[11px] font-bold tracking-wide text-white uppercase"
                            x-text="kategori">{{ $awal['kategori'] }}</span>
                        <span class="inline-flex items-center gap-1.5">
                            <x-ui.icon name="calendar" class="size-4 text-brand-700" /> <span
                                x-text="tanggalTampil">Tanggal Publish</span>
                        </span>
                    </div>
                    <h3 class="mb-2 line-clamp-2 text-lg leading-snug font-bold text-stone-900"
                        x-text="judul || 'Judul Berita'">{{ $awal['judul'] ?: 'Judul Berita' }}</h3>
                    <p class="mb-5 line-clamp-3 text-sm text-stone-600" x-text="ringkasan || 'Ringkasan Berita'">
                        {{ $awal['ringkasan'] ?: 'Ringkasan Berita' }}</p>
                    <span class="inline-flex items-center gap-1.5 text-sm font-bold text-brand-700">Baca Selengkapnya
                        <x-ui.icon name="arrow-right" class="size-4" /></span>
                </div>
            </article>

            <p class="mt-4 rounded-xl border border-stone-200 bg-white p-3 text-xs text-stone-600"
                x-show="status === 'draft'" @if ($awal['status'] !== 'draft') x-cloak @endif>
                <strong>Draft</strong> tidak tampil di website sampai statusnya diubah ke Published.
            </p>
        </aside>
    </form>
</x-layouts.admin>
