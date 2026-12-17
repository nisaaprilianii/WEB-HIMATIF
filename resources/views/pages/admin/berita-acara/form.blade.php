<x-layouts.admin :title="'Tulis Berita Acara'">
    <x-admin.page-header title="Berita Acara" :subtitle="$rapat->judul . ' · ' . $rapat->tanggal->locale('id')->translatedFormat('d F Y')"
        :back="route('admin.berita-acara.index')">
        @if ($ba->exists)
            <x-ui.button :href="route('admin.berita-acara.show', $rapat)" variant="outline" icon="document">Pratinjau &amp; Unduh</x-ui.button>
        @endif
    </x-admin.page-header>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[1fr_21rem]">
        <form method="POST" enctype="multipart/form-data" action="{{ route('admin.berita-acara.update', $rapat) }}"
            class="space-y-6">
            @csrf
            @method('PUT')

            <x-admin.card title="Hasil Kegiatan">
                <div class="editor-tanpa-lampiran">
                    <input type="hidden" id="hasil_kegiatan" name="hasil_kegiatan"
                        value="{{ old('hasil_kegiatan', $ba->hasil_kegiatan) }}">
                    <trix-editor id="hasil-editor" input="hasil_kegiatan" class="trix-content"
                        placeholder="Tulis hasil rapat: poin pembahasan, keputusan, dan to-do tiap divisi..."
                        @if ($errors->has('hasil_kegiatan')) aria-invalid="true" @endif></trix-editor>
                </div>
                <p class="mt-1.5 text-xs text-stone-500">Gunakan tombol judul (H) untuk sub-bagian seperti “A. Divisi
                    Acara”, serta daftar poin/bernomor. Foto dimasukkan lewat kolom Dokumentasi di bawah.</p>
                @error('hasil_kegiatan')
                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </x-admin.card>

            <x-admin.card title="Dokumentasi">
                @if ($ba->dokumentasis->isNotEmpty())
                    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        @foreach ($ba->dokumentasis as $dok)
                            <div class="rounded-xl border border-stone-200 p-3">
                                <img src="{{ route('admin.berita-acara.gambar', [$rapat, $dok]) }}" alt="Dokumentasi"
                                    class="mb-3 aspect-video w-full rounded-lg bg-stone-100 object-cover">
                                <input type="text" name="keterangan[{{ $dok->id }}]" maxlength="200"
                                    value="{{ old('keterangan.' . $dok->id, $dok->keterangan) }}"
                                    placeholder="Keterangan foto (opsional)" class="form-control mb-2 py-1.5 text-xs">
                                <label class="flex items-center gap-2 text-xs text-stone-600">
                                    <input type="checkbox" name="hapus[]" value="{{ $dok->id }}"
                                        class="rounded border-stone-300"> Hapus foto ini saat disimpan
                                </label>
                            </div>
                        @endforeach
                    </div>
                @endif

                <label for="dokumentasi" class="mb-1.5 block text-sm font-semibold text-stone-900">Tambah foto</label>
                <input type="file" id="dokumentasi" name="dokumentasi[]" multiple accept="image/png,image/jpeg"
                    class="form-control">
                <p class="mt-1.5 text-xs text-stone-500">JPG/PNG, maksimal 5 MB per foto dan 10 foto per berita acara.
                    Foto diperkecil otomatis.</p>
                @error('dokumentasi')
                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
                @error('dokumentasi.*')
                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </x-admin.card>

            <div class="flex flex-col gap-3 sm:flex-row">
                <x-ui.button type="submit" name="aksi" value="draft" variant="outline"
                    class="sm:flex-1">Simpan Draft</x-ui.button>
                <x-ui.button type="submit" name="aksi" value="kirim" class="sm:flex-1"
                    onclick="return confirm(@js('Setelah dikirim, berita acara terbaca seluruh pengurus dan terkunci. Kirim sekarang?'))">
                    Simpan &amp; Kirim</x-ui.button>
            </div>
        </form>

        <aside class="xl:sticky xl:top-5 xl:self-start">
            <x-admin.card title="Terisi Otomatis">
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-xs font-semibold text-stone-500">Judul</dt>
                        <dd class="font-semibold text-stone-900">{{ $otomatis['judul'] }}<br>{{ $otomatis['subjudul'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-stone-500">Perihal</dt>
                        <dd class="text-stone-900">
                            {{ $otomatis['perihal'] ?: 'Belum diisi (ubah di form rapat)' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-stone-500">Tempat &amp; waktu</dt>
                        <dd class="text-stone-900">{{ $otomatis['tempat'] }}<br>{{ $otomatis['tanggal'] }},
                            {{ $otomatis['waktu'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-stone-500">Peserta (dari absensi)</dt>
                        <dd class="text-stone-900">{{ count($otomatis['peserta']) }} orang tercatat hadir</dd>
                    </div>
                </dl>
                <p class="mt-4 text-xs text-stone-500">Kop surat, data rapat, dan daftar peserta disusun otomatis. Lihat
                    hasilnya lewat tombol Pratinjau.</p>
                @can('update', $rapat)
                    <a href="{{ route('admin.rapat.edit', $rapat) }}"
                        class="mt-3 inline-block text-xs font-semibold text-brand-700 hover:underline">Ubah data di form
                        rapat</a>
                @endcan
            </x-admin.card>
        </aside>
    </div>
</x-layouts.admin>