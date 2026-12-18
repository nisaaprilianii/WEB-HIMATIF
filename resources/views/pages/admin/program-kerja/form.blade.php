@php
    $baru = !$pk->exists;
    $awal = [
        'dept' => (string) old('departemen_id', $pk->departemen_id),
        'ketua' => (string) old('ketua_pelaksana_id', $pk->ketua_pelaksana_id),
        'opsi' => $pengurusOpsi,
    ];
@endphp

<x-layouts.admin :title="$baru ? 'Tambah Program Kerja' : 'Edit Program Kerja'">
    <x-admin.page-header :title="$baru ? 'Tambah Program Kerja' : 'Edit Program Kerja'"
        subtitle="Program kerja yang disimpan langsung terlihat oleh seluruh BPH. Klik Publish di halaman detail untuk menampilkannya di website."
        :back="$baru ? route('admin.program-kerja.index') : route('admin.program-kerja.show', $pk)">
        <x-ui.button type="submit" form="form-proker" icon="save">Simpan</x-ui.button>
    </x-admin.page-header>

    <form id="form-proker" method="POST" enctype="multipart/form-data"
        action="{{ $baru ? route('admin.program-kerja.store') : route('admin.program-kerja.update', $pk) }}"
        x-data="{
            ...@js($awal),
            get tampil() { return this.opsi.filter(o => !this.dept || String(o.departemen_id) === this.dept) },
            init() {
                this.$watch('dept', () => {
                    if (!this.tampil.some(o => String(o.id) === this.ketua)) this.ketua = '';
                });
            },
        }" class="space-y-6">
        @csrf
        @unless ($baru)
            @method('PUT')
        @endunless

        <x-admin.card title="Informasi Utama">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <x-form.input name="nama" label="Nama Program Kerja" :value="$pk->nama" required
                        maxlength="150" />
                </div>

                @if ($terkunci)
                    <div>
                        <p class="mb-1.5 text-sm font-semibold text-stone-900">Departemen</p>
                        <p class="form-control bg-stone-50">{{ $departemens->firstWhere('id', $terkunci)?->nama }}</p>
                    </div>
                @else
                    <x-form.select name="departemen_id" label="Departemen Penyelenggara" x-model="dept"
                        :options="['' => 'Tingkat Himpunan (lintas departemen)'] +
                            $departemens->pluck('kode', 'id')->all()" />
                @endif

                <div>
                    <label for="ketua_pelaksana_id" class="mb-1.5 block text-sm font-semibold text-stone-900">Ketua
                        Pelaksana</label>
                    <div class="relative">
                        <select id="ketua_pelaksana_id" name="ketua_pelaksana_id" x-model="ketua"
                            class="form-control appearance-none pr-10">
                            <option value="">Belum ditentukan</option>
                            <template x-for="o in tampil" :key="o.id">
                                <option :value="String(o.id)" x-text="o.label"></option>
                            </template>
                        </select>
                        <x-ui.icon name="chevron-down"
                            class="pointer-events-none absolute top-1/2 right-3.5 size-4 -translate-y-1/2 text-stone-500" />
                    </div>
                    <p class="mt-1.5 text-xs text-stone-500">Dari Data BPH aktif; mengikuti departemen yang dipilih.</p>
                    @error('ketua_pelaksana_id')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <x-form.input type="date" name="tanggal_mulai" label="Tanggal Mulai" :value="$pk->tanggal_mulai?->format('Y-m-d')" required />
                <x-form.input type="date" name="tanggal_selesai" label="Tanggal Selesai" :value="$pk->tanggal_selesai?->format('Y-m-d')"
                    required />

                <x-form.select name="kategori" label="Kategori" :value="$pk->kategori" :options="['' => 'Tanpa kategori'] +
                    array_combine(config('himatif.kategori_proker'), config('himatif.kategori_proker'))" />
                <x-form.input type="number" name="target_peserta" label="Target Peserta (opsional)" :value="$pk->target_peserta"
                    min="1" />

                <div class="sm:col-span-2">
                    <x-form.input name="lokasi" label="Lokasi" :value="$pk->lokasi" maxlength="255" />
                </div>
            </div>
        </x-admin.card>

        <x-admin.card title="Detail">
            <div class="space-y-5">
                <x-form.textarea name="deskripsi" label="Deskripsi" rows="6" :value="$pk->deskripsi" maxlength="5000"
                    hint="Wajib terisi sebelum diterbitkan." />

                <x-form.image name="thumbnail" label="Thumbnail (tampil di beranda)" :current="$pk->thumbnail ? $pk->thumbnailUrl() : null"
                    hint="JPG, PNG, atau WEBP, maks 2 MB. Disarankan 1920 × 1080 px." />

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <x-form.input type="url" name="tautan_dokumentasi" label="Tautan Dokumentasi (Google Drive)"
                        :value="$pk->tautan_dokumentasi" placeholder="https://drive.google.com/..."
                        hint="Tampil di halaman detail publik setelah kegiatan selesai." />
                    <x-form.input type="url" name="tautan_pendaftaran" label="Tautan Pendaftaran (opsional)"
                        :value="$pk->tautan_pendaftaran" placeholder="https://..." />
                </div>

                @unless ($baru)
                    <x-form.checkbox name="dibatalkan" label="Program kerja ini dibatalkan" :checked="$pk->dibatalkan" />
                @endunless
            </div>
        </x-admin.card>
    </form>
</x-layouts.admin>
