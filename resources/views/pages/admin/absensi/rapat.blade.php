<x-layouts.admin :title="'Kehadiran: ' . $rapat->judul">
    <x-admin.page-header :title="'Kehadiran: ' . $rapat->judul" :subtitle="$rapat->tanggal->locale('id')->translatedFormat('l, d F Y') . ' · ' . $rapat->waktuLabel()" :back="route('admin.rapat.show', $rapat)">
        @if ($bisaKelola)
            <x-ui.button :href="route('admin.rapat.absensi.layar', $rapat)" icon="clipboard">Layar QR</x-ui.button>
        @endif
    </x-admin.page-header>

    <div class="mb-8 grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-6">
        <x-admin.stat-card label="Hadir" :value="$ringkasan['hadir']" icon="check-circle" tone="green" />
        <x-admin.stat-card label="Terlambat" :value="$ringkasan['terlambat']" icon="clock" tone="yellow" />
        <x-admin.stat-card label="Izin" :value="$ringkasan['izin']" icon="document" tone="blue" />
        <x-admin.stat-card label="Sakit" :value="$ringkasan['sakit']" icon="document" tone="purple" />
        <x-admin.stat-card label="Alpa" :value="$ringkasan['alpa']" icon="bell" tone="red" />
        <x-admin.stat-card label="Belum absen" :value="$belumAbsen" icon="users" tone="blue" />
    </div>

    <div class="overflow-x-auto rounded-2xl border border-stone-200">
        <table class="w-full min-w-200 text-left text-sm">
            <thead class="bg-stone-50 text-xs font-bold tracking-wide text-stone-500 uppercase">
                <tr>
                    <th class="px-5 py-3">Pengurus</th>
                    <th class="px-5 py-3">Jabatan</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3">Waktu</th>
                    <th class="px-5 py-3">Keterangan</th>
                    @if ($bisaKelola && $bisaCatat)
                        <th class="px-5 py-3">Koreksi manual</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @foreach ($peserta as $p)
                    @php($absensi = $absensis->get($p->id))
                    <tr>
                        <td class="px-5 py-3">
                            <p class="font-semibold text-stone-900">{{ $p->mahasiswa->nama }}</p>
                            <p class="text-xs text-stone-500">{{ $p->mahasiswa->nim }}</p>
                        </td>
                        <td class="px-5 py-3">
                            <x-ui.badge :variant="$p->jabatan->badge()">{{ $p->jabatan->label() }}</x-ui.badge>
                        </td>
                        <td class="px-5 py-3">
                            @if ($absensi)
                                <x-ui.badge :variant="$absensi->status->badge()" dot>{{ $absensi->status->label() }}</x-ui.badge>
                                @if ($absensi->izin_status)
                                    <span class="ml-1 text-xs text-stone-500">&middot;
                                        {{ strtolower($absensi->izin_status->label()) }}</span>
                                @endif
                            @else
                                <x-ui.badge variant="neutral" dot>Belum absen</x-ui.badge>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-stone-600">
                            {{ $absensi?->waktu_absen?->format('H:i') ?? '-' }}
                            @if ($absensi)
                                <span class="text-xs text-stone-400">({{ $absensi->metodeLabel() }})</span>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-stone-600">{{ $absensi?->keterangan ?: '-' }}</td>
                        @if ($bisaKelola && $bisaCatat)
                            <td class="px-5 py-3">
                                <form method="POST" action="{{ route('admin.rapat.absensi.update', [$rapat, $p]) }}"
                                    class="flex items-center gap-2">
                                    @csrf
                                    @method('PUT')
                                    <select name="status" class="form-control w-32 py-1.5 text-xs"
                                        aria-label="Status kehadiran">
                                        @foreach (\App\Enums\StatusKehadiran::options() as $value => $label)
                                            <option value="{{ $value }}" @selected($absensi?->status->value === $value)>
                                                {{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" name="keterangan" value="{{ $absensi?->keterangan }}"
                                        placeholder="Keterangan" maxlength="255"
                                        class="form-control w-40 py-1.5 text-xs">
                                    <x-ui.button type="submit" variant="outline" size="sm">Simpan</x-ui.button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-layouts.admin>
