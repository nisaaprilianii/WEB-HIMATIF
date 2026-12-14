@php($baru = ! $rapat->exists)
@php($jenisAwal = old('jenis', $rapat->jenis?->value ?? array_key_first($jenisOptions)))

<x-layouts.admin :title="$baru ? 'Jadwalkan Rapat' : 'Edit Rapat'">
    <x-admin.page-header :title="$baru ? 'Jadwalkan Rapat' : 'Edit Rapat'" :back="route('admin.rapat.index')" />

    <x-admin.card title="Detail Rapat" class="max-w-3xl">
        <form method="POST" class="space-y-5"
            action="{{ $baru ? route('admin.rapat.store') : route('admin.rapat.update', $rapat) }}"
            x-data="{
                jenis: @js($jenisAwal),
                departemen: @js((string) old('departemen_id', $departemenTerkunci ?? $rapat->departemen_id)),
                divisi: @js((string) old('divisi_id', $rapat->divisi_id)),
                divisiMap: @js($divisiMap),
                get divisis() { return this.divisiMap[this.departemen] ?? []; },
                init() { this.$watch('departemen', () => this.divisi = ''); },
            }">
            @csrf
            @unless ($baru)
                @method('PUT')
            @endunless

            <x-form.input name="judul" label="Judul rapat" placeholder="Rapat Evaluasi Bulanan" :value="$rapat->judul"
                required />

            <x-form.select name="jenis" label="Jenis rapat" :options="$jenisOptions" :value="$jenisAwal" required
                x-model="jenis" hint="Menentukan siapa saja pengurus yang menjadi peserta." />

            <div x-show="['departemen', 'divisi'].includes(jenis)" x-cloak
                class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-form.select name="departemen_id" label="Departemen" placeholder="Pilih departemen"
                    :options="$departemens->pluck('kode', 'id')->all()"
                    :value="$departemenTerkunci ?? $rapat->departemen_id" x-model="departemen"
                    :disabled="(bool) $departemenTerkunci"
                    :hint="$departemenTerkunci ? 'Terkunci sesuai departemen Anda.' : null" />

                <div x-show="jenis === 'divisi'" x-cloak class="space-y-1.5">
                    <label for="divisi_id" class="block text-sm font-semibold text-stone-900">Divisi</label>
                    <div class="relative">
                        <select id="divisi_id" name="divisi_id" x-on:change="divisi = $event.target.value"
                            class="form-control appearance-none pr-10">
                            <option value="">Pilih divisi</option>
                            <template x-for="d in divisis" :key="d.id">
                                <option :value="d.id" x-text="d.nama" :selected="String(d.id) === divisi"></option>
                            </template>
                        </select>
                        <x-ui.icon name="chevron-down"
                            class="pointer-events-none absolute top-1/2 right-3.5 size-4 -translate-y-1/2 text-stone-500" />
                    </div>
                    @error('divisi_id')
                        <p class="text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                <x-form.input type="date" name="tanggal" label="Tanggal" :value="$rapat->tanggal?->format('Y-m-d')" required />
                <x-form.input type="time" name="jam_mulai" label="Jam mulai" :value="substr((string) $rapat->jam_mulai, 0, 5)" required />
                <x-form.input type="time" name="jam_selesai" label="Jam selesai" :value="substr((string) $rapat->jam_selesai, 0, 5)" required />
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-form.input name="lokasi" label="Lokasi" placeholder="Ruang Himpunan" :value="$rapat->lokasi" />
                <x-form.input type="url" name="tautan_online" label="Tautan online (opsional)"
                    placeholder="https://meet.google.com/..." :value="$rapat->tautan_online" />
            </div>

            <x-form.textarea name="deskripsi" label="Agenda / pembahasan" rows="4" :value="$rapat->deskripsi" />

            @unless ($baru)
                <x-form.select name="status" label="Status rapat" :options="\App\Enums\StatusRapat::options()"
                    :value="$rapat->status->value" required />
            @endunless

            <x-ui.button type="submit"
                class="w-full">{{ $baru ? 'Jadwalkan Rapat' : 'Simpan Perubahan' }}</x-ui.button>
        </form>
    </x-admin.card>
</x-layouts.admin>