<x-layouts.admin title="Absensi">
    <x-admin.page-header title="Absensi"
        subtitle="Catat kehadiran rapat dengan memindai QR yang ditampilkan sekretaris, lalu pantau riwayat kehadiran Anda." />

    @if (! $pengurus)
        <x-ui.empty-state icon="clipboard" title="Akun ini bukan pengurus aktif"
            message="Absensi hanya untuk pengurus aktif pada periode yang berjalan." />
    @else
        @if ($terbuka->isNotEmpty())
            <div class="mb-8">
                <x-admin.panel title="Absensi Sedang Dibuka" icon="bell">
                    @foreach ($terbuka as $rapat)
                        <div
                            class="mb-3 flex items-center gap-4 rounded-xl border border-brand-200 bg-brand-50 p-4 last:mb-0">
                            <span
                                class="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-800 text-white">
                                <x-ui.icon name="clipboard" class="size-5" />
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-bold text-stone-900">{{ $rapat->judul }}</span>
                                <span class="block text-xs text-stone-600">{{ $rapat->waktuLabel() }} &middot; Scan QR di
                                    layar sekretaris dengan kamera HP Anda.</span>
                            </span>
                        </div>
                    @endforeach
                </x-admin.panel>
            </div>
        @endif

        <div class="mb-8 grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-5">
            <x-admin.stat-card label="Hadir" :value="$ringkasan['hadir']" icon="check-circle" tone="green" />
            <x-admin.stat-card label="Terlambat" :value="$ringkasan['terlambat']" icon="clock" tone="yellow" />
            <x-admin.stat-card label="Izin / Sakit" :value="$ringkasan['izin'] + $ringkasan['sakit']" icon="document" tone="blue" />
            <x-admin.stat-card label="Alpa" :value="$ringkasan['alpa']" icon="bell" tone="red" />
            <x-admin.stat-card label="Kehadiran" :value="$persen !== null ? $persen . '%' : null" icon="clipboard" tone="purple" />
        </div>

        @if ($riwayat->isEmpty())
            <x-ui.empty-state icon="clipboard" title="Belum ada riwayat"
                message="Riwayat kehadiran akan muncul setelah Anda mengikuti rapat." />
        @else
            <div class="overflow-x-auto rounded-2xl border border-stone-200">
                <table class="w-full min-w-160 text-left text-sm">
                    <thead class="bg-stone-50 text-xs font-bold tracking-wide text-stone-500 uppercase">
                        <tr>
                            <th class="px-5 py-3">Rapat</th>
                            <th class="px-5 py-3">Tanggal</th>
                            <th class="px-5 py-3">Waktu absen</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($riwayat as $absensi)
                            <tr>
                                <td class="px-5 py-4">
                                    <p class="font-bold text-stone-900">{{ $absensi->rapat->judul }}</p>
                                    <x-ui.badge :variant="$absensi->rapat->jenis->badge()">{{ $absensi->rapat->jenis->label() }}</x-ui.badge>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-stone-700">
                                    {{ $absensi->rapat->tanggal->locale('id')->translatedFormat('D, d M Y') }}</td>
                                <td class="px-5 py-4 text-stone-600">
                                    {{ $absensi->waktu_absen?->format('H:i') ?? '-' }}
                                    <span class="text-xs text-stone-400">({{ $absensi->metodeLabel() }})</span>
                                </td>
                                <td class="px-5 py-4">
                                    <x-ui.badge :variant="$absensi->status->badge()" dot>{{ $absensi->status->label() }}</x-ui.badge>
                                </td>
                                <td class="px-5 py-4 text-stone-600">{{ $absensi->keterangan ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <x-ui.pagination :paginator="$riwayat" />
        @endif
    @endif
</x-layouts.admin>