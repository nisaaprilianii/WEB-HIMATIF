@php($baru = !$rapat->exists)
@php($jenisAwal = old('jenis', $rapat->jenis?->value ?? array_key_first($jenisOptions)))

<x-layouts.admin :title="$baru ? 'Jadwalkan Rapat' : 'Edit Rapat'">
    <x-admin.page-header :title="$baru ? 'Jadwalkan Rapat' : 'Edit Rapat'" :back="route('admin.rapat.index')" />

    <x-admin.card title="Detail Rapat" class="max-w-3xl">
        <form method="POST" class="space-y-5"
            action="{{ $baru ? route('admin.rapat.store') : route('admin.rapat.update', $rapat) }}"
            x-data="{
                jenis: @js($jenisAwal),
                departemen: @js((string) old('departemen_id', $departemenTerkunci ?? $rapat->departemen_id)),
                tanggal: @js(old('tanggal', $rapat->tanggal?->format('Y-m-d'))),
                mulai: @js(old('jam_mulai', substr((string) $rapat->jam_mulai, 0, 5))),
                selesai: @js(old('jam_selesai', substr((string) $rapat->jam_selesai, 0, 5))),
                catatan: null,
                timer: null,
                cek() {
                    clearTimeout(this.timer);
                    this.timer = setTimeout(async () => {
                        if (!this.tanggal || !this.mulai || !this.selesai || this.selesai <= this.mulai) {
                            this.catatan = null;
                            return;
                        }
                        const params = new URLSearchParams({
                            jenis: this.jenis,
                            departemen_id: this.departemen || '',
                            tanggal: this.tanggal,
                            jam_mulai: this.mulai,
                            jam_selesai: this.selesai,
                            abaikan: @js($rapat->id ?? ''),
                        });
                        try {
                            const res = await fetch(@js(route('admin.rapat.cek-jadwal')) + '?' + params, { headers: { 'Accept': 'application/json' } });
                            this.catatan = res.ok ? (await res.json()).pesan : null;
                        } catch (e) {
                            this.catatan = null;
                        }
                    }, 300);
                },
                init() { this.cek(); },
            }">
            @csrf
            @unless ($baru)
                @method('PUT')
            @endunless

            <x-form.input name="judul" label="Judul rapat" placeholder="Rapat Evaluasi Bulanan" :value="$rapat->judul"
                required />

            <div>
                <x-form.input name="nama_kegiatan" label="Nama kegiatan (opsional)" placeholder="IT HOLIC 2026"
                    :value="$rapat->nama_kegiatan" list="saran-kegiatan" maxlength="150"
                    hint="Isi bila rapat ini membahas satu kegiatan/proker. Dipakai di berita acara beserta nomor otomatis “Rapat ke-N”." />
                <datalist id="saran-kegiatan">
                    @foreach ($namaKegiatanSaran as $saran)
                        <option value="{{ $saran }}"></option>
                    @endforeach
                </datalist>
            </div>

            <x-form.select name="jenis" label="Jenis rapat" :options="$jenisOptions" :value="$jenisAwal" required
                x-model="jenis" x-on:change="cek()"
                hint="Seluruh BPH = semua pengurus aktif. Departemen = hanya pengurus departemen yang dipilih." />

            <div x-show="jenis === 'departemen'" x-cloak>
                <x-form.select name="departemen_id" label="Departemen" placeholder="Pilih departemen" :options="$departemens->pluck('kode', 'id')->all()"
                    :value="$departemenTerkunci ?? $rapat->departemen_id" :disabled="(bool) $departemenTerkunci" x-model="departemen" x-on:change="cek()" :hint="$departemenTerkunci ? 'Terkunci sesuai departemen Anda.' : null" />
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                <x-form.input type="date" name="tanggal" label="Tanggal" :value="$rapat->tanggal?->format('Y-m-d')" required
                    x-model="tanggal" x-on:input="cek()" hint="Rapat Seluruh BPH hanya boleh satu kali dalam sehari." />
                <x-form.input type="time" name="jam_mulai" label="Jam mulai" :value="substr((string) $rapat->jam_mulai, 0, 5)" required
                    x-model="mulai" x-on:input="cek()" />
                <x-form.input type="time" name="jam_selesai" label="Jam selesai" :value="substr((string) $rapat->jam_selesai, 0, 5)" required
                    x-model="selesai" x-on:input="cek()" />
            </div>

            {{-- Pemberitahuan jadwal bentrok. Hilang sendiri begitu tanggal/jam sudah aman. --}}
            <div x-show="catatan" x-cloak x-transition role="alert"
                class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                <x-ui.icon name="bell" class="mt-0.5 size-5 shrink-0 text-amber-600" />
                <p x-text="catatan"></p>
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-form.input name="lokasi" label="Lokasi" placeholder="Ruang Himpunan" :value="$rapat->lokasi" />
                <x-form.input type="url" name="tautan_online" label="Tautan online (opsional)"
                    placeholder="https://meet.google.com/..." :value="$rapat->tautan_online" />
            </div>

            <x-form.textarea name="deskripsi" label="Perihal rapat" rows="4" :value="$rapat->deskripsi"
                hint="Tampil sebagai “Perihal Kegiatan” di berita acara." />

            @unless ($baru)
                <x-form.select name="status" label="Status rapat" :options="['aktif' => 'Aktif (mengikuti jadwal otomatis)', 'dibatalkan' => 'Dibatalkan']" :value="$rapat->status === \App\Enums\StatusRapat::Dibatalkan ? 'dibatalkan' : 'aktif'" required
                    hint="Dijadwalkan, Segera, Berlangsung, dan Selesai berubah otomatis sesuai tanggal dan jam. Pilih Dibatalkan hanya bila rapat tidak jadi dilaksanakan." />
            @endunless

            <x-ui.button type="submit"
                class="w-full">{{ $baru ? 'Jadwalkan Rapat' : 'Simpan Perubahan' }}</x-ui.button>
        </form>
    </x-admin.card>
</x-layouts.admin>
