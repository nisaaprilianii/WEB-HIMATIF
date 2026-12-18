@php
    $orangOld = fn(string $kunci, array $default) => old($kunci)
        ? [
            'pengurus_id' => old("{$kunci}.pengurus_id"),
            'nama' => old("{$kunci}.nama"),
            'manual' => blank(old("{$kunci}.pengurus_id")) && filled(old("{$kunci}.nama")),
        ]
        : $default;

    // old() diutamakan setelah validasi gagal.
    $divisis = old('divisis')
        ? collect(old('divisis'))->map(fn($d) => [
            'nama' => $d['nama'] ?? '',
            'jobdesk' => $d['jobdesk'] ?? '',
            'anggotas' => collect($d['anggotas'] ?? [])->map(fn($a) => [
                'pengurus_id' => $a['pengurus_id'] ?? '',
                'nama' => $a['nama'] ?? '',
                'peran' => $a['peran'] ?? 'anggota',
                'manual' => blank($a['pengurus_id'] ?? null),
            ])->values()->all(),
        ])->values()->all()
        : $awal['divisis'];

    $state = [
        'judul' => old('judul', $awal['judul']),
        'pelindung' => old('pelindung', $awal['pelindung']),
        'pembina' => old('pembina', $awal['pembina']),
        'pengawas' => old('pengawas', $awal['pengawas']),
        'sekretaris' => $orangOld('sekretaris', $awal['sekretaris']),
        'bendahara' => $orangOld('bendahara', $awal['bendahara']),
        'divisis' => $divisis,
    ];
@endphp

<x-layouts.admin :title="'Kepanitiaan: ' . $pk->nama">
    <x-admin.page-header :title="'Kepanitiaan: ' . $pk->nama"
        subtitle="Disimpan sebagai Draft dan hanya terlihat pengelola sampai Anda klik Bagikan ke BPH."
        :back="$kp ? route('admin.kepanitiaan.show', $pk) : route('admin.program-kerja.show', $pk)">
        <x-ui.button type="submit" form="form-panitia" icon="save">Simpan & Pratinjau</x-ui.button>
    </x-admin.page-header>

    <script>
        function panitia(awal, urlCari) {
            let n = 0;
            const orang = (a = {}) => ({
                k: ++n, pengurus_id: a.pengurus_id ?? '', nama: a.nama ?? '', peran: a.peran ?? 'anggota',
                manual: a.manual ?? false, q: '', hasil: [], buka: false,
            });
            const divisi = (d = {}) => ({
                k: ++n, nama: d.nama ?? '', jobdesk: d.jobdesk ?? '', anggotas: (d.anggotas ?? []).map(orang),
            });
            const umum = ['Acara', 'Humas', 'Danus', 'Korlap & Logistik', 'PDD'];

            return {
                judul: awal.judul, pelindung: awal.pelindung, pembina: awal.pembina, pengawas: awal.pengawas,
                sekretaris: orang(awal.sekretaris), bendahara: orang(awal.bendahara),
                divisis: awal.divisis.length ? awal.divisis.map(divisi) : [divisi()],

                tambahDivisi() { this.divisis.push(divisi()); },
                hapusDivisi(i) { this.divisis.splice(i, 1); },
                isiUmum() {
                    const ada = this.divisis.map(d => d.nama.trim().toLowerCase());
                    umum.forEach(nama => { if (! ada.includes(nama.toLowerCase())) this.divisis.push(divisi({ nama })); });
                    // buang divisi kosong bawaan (tanpa nama, anggota, dan jobdesk)
                    this.divisis = this.divisis.filter(d => d.nama.trim() !== '' || d.anggotas.length || d.jobdesk.trim() !== '');
                },
                pindah(i, arah) {
                    const j = i + arah;
                    if (j < 0 || j >= this.divisis.length) return;
                    [this.divisis[i], this.divisis[j]] = [this.divisis[j], this.divisis[i]];
                },
                tambahAnggota(d) { d.anggotas.push(orang()); },
                hapusAnggota(d, k) { d.anggotas.splice(k, 1); },

                async cari(a) {
                    a.buka = true;
                    if (a.q.trim().length < 2) { a.hasil = []; return; }
                    const r = await fetch(urlCari + '?q=' + encodeURIComponent(a.q.trim()), { headers: { Accept: 'application/json' } });
                    a.hasil = r.ok ? await r.json() : [];
                },
                pilih(a, p) { a.pengurus_id = p.id; a.nama = p.nama; a.manual = false; a.buka = false; a.q = ''; a.hasil = []; },
                lainnya(a) { a.pengurus_id = ''; a.manual = true; a.nama = a.q; a.buka = false; },
                ganti(a) { a.pengurus_id = ''; a.nama = ''; a.manual = false; a.q = ''; },
            };
        }
    </script>

    <form id="form-panitia" method="POST" action="{{ route('admin.kepanitiaan.simpan', $pk) }}"
        x-data="panitia(@js($state), @js(route('admin.kepanitiaan.cari', $pk)))" class="space-y-6">
        @csrf
        @method('PUT')

        <x-admin.card title="Judul & Pimpinan">
            <div class="space-y-5">
                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-stone-900">Judul <span class="text-brand-500">*</span></label>
                    <input type="text" name="judul" x-model="judul" maxlength="150" required class="form-control">
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-stone-900">Pelindung</label>
                        <textarea name="pelindung" x-model="pelindung" rows="2" maxlength="1000" class="form-control resize-y"
                            placeholder="Satu nama per baris (lengkap dengan gelar)"></textarea>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-semibold text-stone-900">Pembina</label>
                        <textarea name="pembina" x-model="pembina" rows="2" maxlength="1000" class="form-control resize-y"
                            placeholder="Satu nama per baris (lengkap dengan gelar)"></textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-sm font-semibold text-stone-900">Pengawas <span class="font-normal text-stone-500">(opsional)</span></label>
                        <textarea name="pengawas" x-model="pengawas" rows="1" maxlength="1000" class="form-control resize-y"
                            placeholder="Contoh: Purna HIMATIF. Kosongkan bila tidak ada."></textarea>
                    </div>
                </div>

                <dl class="grid grid-cols-1 gap-4 rounded-xl bg-stone-50 p-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold text-stone-500">Penanggung Jawab (otomatis: Ketua & Wakil Ketua)</dt>
                        <dd class="font-semibold text-stone-900">{{ $penanggungJawab ? implode(', ', $penanggungJawab) : 'Belum ada data Ketua / Wakil Ketua' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-stone-500">Ketua Pelaksana (otomatis dari program kerja)</dt>
                        <dd class="font-semibold {{ $ketua ? 'text-stone-900' : 'text-amber-700' }}">
                            {{ $ketua ?? 'Belum ditentukan, isi di Edit Program Kerja' }}</dd>
                    </div>
                </dl>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <p class="mb-1.5 text-sm font-semibold text-stone-900">Sekretaris Acara</p>
                        @include('pages.admin.kepanitiaan._pemilih', ['m' => 'sekretaris', 'np' => "'sekretaris[pengurus_id]'", 'nn' => "'sekretaris[nama]'"])
                    </div>
                    <div>
                        <p class="mb-1.5 text-sm font-semibold text-stone-900">Bendahara Acara</p>
                        @include('pages.admin.kepanitiaan._pemilih', ['m' => 'bendahara', 'np' => "'bendahara[pengurus_id]'", 'nn' => "'bendahara[nama]'"])
                    </div>
                </div>
            </div>
        </x-admin.card>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-bold text-stone-900">Divisi</h2>
            <button type="button" x-on:click="isiUmum()"
                class="rounded-lg border border-brand-800 px-3.5 py-1.5 text-xs font-semibold text-brand-800 hover:bg-brand-50">
                Isi divisi umum (Acara, Humas, Danus, Korlap & Logistik, PDD)
            </button>
        </div>

        <template x-for="(d, i) in divisis" :key="d.k">
            <x-admin.card>
                <div class="mb-4 flex flex-wrap items-end gap-3">
                    <div class="min-w-56 flex-1">
                        <label class="mb-1.5 block text-sm font-semibold text-stone-900">Nama Divisi <span class="text-brand-500">*</span></label>
                        <input type="text" :name="`divisis[${i}][nama]`" x-model="d.nama" maxlength="100" required
                            list="daftar-divisi" class="form-control" placeholder="Contoh: Acara">
                    </div>
                    <div class="flex gap-1.5">
                        <button type="button" x-on:click="pindah(i, -1)" :disabled="i === 0" aria-label="Naikkan"
                            class="rounded-lg border border-stone-300 px-3 py-2 text-sm font-semibold text-stone-600 hover:bg-stone-50 disabled:opacity-40">↑</button>
                        <button type="button" x-on:click="pindah(i, 1)" :disabled="i === divisis.length - 1" aria-label="Turunkan"
                            class="rounded-lg border border-stone-300 px-3 py-2 text-sm font-semibold text-stone-600 hover:bg-stone-50 disabled:opacity-40">↓</button>
                        <button type="button" x-on:click="hapusDivisi(i)" x-show="divisis.length > 1"
                            class="rounded-lg px-3 py-2 text-sm font-semibold text-red-700 hover:bg-red-50">Hapus Divisi</button>
                    </div>
                </div>

                <p class="mb-2 text-sm font-semibold text-stone-900">Anggota</p>
                <div class="space-y-2">
                    <template x-for="(a, j) in d.anggotas" :key="a.k">
                        <div class="flex flex-wrap items-start gap-2">
                            @include('pages.admin.kepanitiaan._pemilih', [
                                'm' => 'a',
                                'np' => '`divisis[${i}][anggotas][${j}][pengurus_id]`',
                                'nn' => '`divisis[${i}][anggotas][${j}][nama]`',
                            ])

                            <select :name="`divisis[${i}][anggotas][${j}][peran]`" x-model="a.peran" aria-label="Peran"
                                class="form-control w-48">
                                <option value="anggota">Anggota</option>
                                <option value="koordinator">Koordinator Divisi</option>
                            </select>
                            <button type="button" x-on:click="hapusAnggota(d, j)" aria-label="Hapus anggota"
                                class="rounded-lg px-2.5 py-2 text-sm font-semibold text-red-700 hover:bg-red-50">✕</button>
                        </div>
                    </template>
                </div>
                <button type="button" x-on:click="tambahAnggota(d)"
                    class="mt-3 inline-flex items-center gap-1.5 rounded-lg border border-brand-800 px-3.5 py-1.5 text-xs font-semibold text-brand-800 hover:bg-brand-50">
                    <x-ui.icon name="plus" class="size-3.5" /> Tambah Anggota
                </button>

                <div class="mt-5">
                    <label class="mb-1.5 block text-sm font-semibold text-stone-900">Jobdesk Divisi</label>
                    <textarea :name="`divisis[${i}][jobdesk]`" x-model="d.jobdesk" rows="4" maxlength="5000"
                        class="form-control resize-y" placeholder="Satu tugas per baris. Nomor dan tanda baca di awal akan dirapikan otomatis."></textarea>
                </div>
            </x-admin.card>
        </template>

        <button type="button" x-on:click="tambahDivisi()"
            class="inline-flex items-center gap-2 rounded-xl border border-dashed border-brand-800 px-5 py-3 text-sm font-semibold text-brand-800 hover:bg-brand-50">
            <x-ui.icon name="plus" class="size-4" /> Tambah Divisi
        </button>

        <datalist id="daftar-divisi">
            @foreach (['Acara', 'Humas', 'Danus', 'Korlap & Logistik', 'PDD', 'Konsumsi', 'Perlengkapan', 'Sponsorship', 'Keamanan'] as $nama)
                <option value="{{ $nama }}">
            @endforeach
        </datalist>
    </form>
</x-layouts.admin>