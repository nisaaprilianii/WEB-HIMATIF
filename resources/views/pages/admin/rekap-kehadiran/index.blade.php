@php
    $baris = $rekap['baris'];
    $ringkasan = $rekap['ringkasan'];

    $warna = fn(?float $p) => $p === null ? 'neutral' : ($p >= 80 ? 'success' : ($p >= 60 ? 'warning' : 'solid'));
    $fmt = fn(?float $p) => $p === null ? '-' : number_format($p, 1, ',', '') . '%';
@endphp

<x-layouts.admin title="Rekap Kehadiran">
    <x-admin.page-header title="Rekap Kehadiran"
        subtitle="Kehadiran pengurus pada seluruh rapat yang sudah selesai. Izin/Sakit yang disetujui tidak mengurangi persentase.">
        <x-ui.button :href="route('admin.rekap-kehadiran.ekspor', $queryEkspor)" icon="download" variant="outline">Ekspor XLSX</x-ui.button>
    </x-admin.page-header>

    <form method="GET"
        class="mb-6 flex flex-wrap items-end gap-3 rounded-2xl border border-stone-200 bg-white p-4 shadow-sm">
        <div class="w-48">
            <label for="periode" class="mb-1 block text-xs font-semibold text-stone-600">Periode</label>
            <select id="periode" name="periode" class="form-control">
                @foreach ($periodes as $p)
                    <option value="{{ $p->id }}" @selected($p->id === $periode->id)>{{ $p->nama }}</option>
                @endforeach
            </select>
        </div>

        @if ($semua)
            <div class="w-44">
                <label for="departemen" class="mb-1 block text-xs font-semibold text-stone-600">Departemen</label>
                <select id="departemen" name="departemen" class="form-control">
                    <option value="">Semua</option>
                    @foreach ($departemens as $d)
                        <option value="{{ $d->id }}" @selected($d->id === $departemenId)>{{ $d->kode }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        <div class="w-40">
            <label for="dari" class="mb-1 block text-xs font-semibold text-stone-600">Dari tanggal</label>
            <input type="date" id="dari" name="dari" value="{{ $dari }}" class="form-control">
        </div>
        <div class="w-40">
            <label for="sampai" class="mb-1 block text-xs font-semibold text-stone-600">Sampai tanggal</label>
            <input type="date" id="sampai" name="sampai" value="{{ $sampai }}" class="form-control">
        </div>

        <x-ui.button type="submit" icon="funnel">Terapkan</x-ui.button>
        <x-ui.button :href="route('admin.rekap-kehadiran.index')" variant="outline">Reset</x-ui.button>
    </form>

    <div class="mb-8 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-admin.stat-card label="Rata-rata kehadiran" :value="$fmt($ringkasan['persen'])" icon="check-circle" tone="green" />
        <x-admin.stat-card :label="'Alpa ≥ ' . $ringkasan['batas_alpa'] . ' kali'" :value="$ringkasan['sorot']" icon="bell" tone="red" />
        <x-admin.stat-card label="Izin menunggu verifikasi" :value="$ringkasan['menunggu']" icon="document" tone="blue" />
    </div>

    @if ($rekap['departemen']->count() > 1)
        <div class="mb-8 overflow-x-auto rounded-2xl border border-stone-200">
            <table class="w-full min-w-120 text-left text-sm">
                <thead class="bg-stone-50 text-xs font-bold tracking-wide text-stone-500 uppercase">
                    <tr>
                        <th class="px-5 py-3">Departemen</th>
                        <th class="px-5 py-3">Pengurus</th>
                        <th class="px-5 py-3">Total Alpa</th>
                        <th class="px-5 py-3">Kehadiran</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach ($rekap['departemen'] as $d)
                        <tr>
                            <td class="px-5 py-3 font-semibold text-stone-900">{{ $d['nama'] }}</td>
                            <td class="px-5 py-3 text-stone-600">{{ $d['pengurus'] }}</td>
                            <td class="px-5 py-3 text-stone-600">{{ $d['alpa'] }}</td>
                            <td class="px-5 py-3">
                                <x-ui.badge :variant="$warna($d['persen'])">{{ $fmt($d['persen']) }}</x-ui.badge>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="overflow-x-auto rounded-2xl border border-stone-200">
        <table class="w-full min-w-240 text-left text-sm">
            <thead class="bg-stone-50 text-xs font-bold tracking-wide text-stone-500 uppercase">
                <tr>
                    <th class="px-5 py-3">Pengurus</th>
                    <th class="px-5 py-3">Jabatan</th>
                    <th class="px-4 py-3 text-center">Rapat</th>
                    <th class="px-4 py-3 text-center">Hadir</th>
                    <th class="px-4 py-3 text-center">Terlambat</th>
                    <th class="px-4 py-3 text-center">Izin</th>
                    <th class="px-4 py-3 text-center">Sakit</th>
                    <th class="px-4 py-3 text-center">Alpa</th>
                    <th class="px-4 py-3 text-center">Menunggu</th>
                    <th class="px-5 py-3">Kehadiran</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse ($baris as $r)
                    <tr @class(['bg-red-50/60' => $r['sorot']])>
                        <td class="px-5 py-3">
                            <p class="font-semibold text-stone-900">{{ $r['pengurus']->mahasiswa->nama }}</p>
                            <p class="text-xs text-stone-500">
                                {{ $r['pengurus']->mahasiswa->nim }} · {{ $r['pengurus']->departemen?->kode ?? 'Pengurus Inti' }}
                                @unless ($r['pengurus']->is_aktif)
                                    · tidak aktif
                                @endunless
                            </p>
                        </td>
                        <td class="px-5 py-3">
                            <x-ui.badge :variant="$r['pengurus']->jabatan->badge()">{{ $r['pengurus']->jabatan->label() }}</x-ui.badge>
                        </td>
                        <td class="px-4 py-3 text-center text-stone-600">{{ $r['total'] }}</td>
                        <td class="px-4 py-3 text-center text-stone-600">{{ $r['hadir'] }}</td>
                        <td class="px-4 py-3 text-center text-stone-600">{{ $r['terlambat'] }}</td>
                        <td class="px-4 py-3 text-center text-stone-600">{{ $r['izin'] }}</td>
                        <td class="px-4 py-3 text-center text-stone-600">{{ $r['sakit'] }}</td>
                        <td class="px-4 py-3 text-center font-semibold {{ $r['sorot'] ? 'text-red-700' : 'text-stone-600' }}">{{ $r['alpa'] }}</td>
                        <td class="px-4 py-3 text-center text-stone-600">{{ $r['menunggu'] ?: '-' }}</td>
                        <td class="px-5 py-3">
                            <x-ui.badge :variant="$warna($r['persen'])">{{ $fmt($r['persen']) }}</x-ui.badge>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="px-5 py-10 text-center text-stone-500">Belum ada data kehadiran untuk filter ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.admin>