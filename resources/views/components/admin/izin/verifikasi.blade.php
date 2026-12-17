<x-layouts.admin title="Verifikasi Izin">
    <x-admin.page-header title="Verifikasi Izin"
        subtitle="Periksa alasan dan bukti pengajuan izin/sakit pengurus, lalu setujui atau tolak." />

    <div class="mb-6 flex gap-2">
        <x-ui.button :href="route('admin.izin.index')" :variant="$tampil === 'menunggu' ? 'primary' : 'outline'" size="sm">
            Menunggu ({{ $jumlahMenunggu }})</x-ui.button>
        <x-ui.button :href="route('admin.izin.index', ['tampil' => 'riwayat'])" :variant="$tampil === 'riwayat' ? 'primary' : 'outline'"
            size="sm">Riwayat</x-ui.button>
    </div>

    @if ($daftar->isEmpty())
        <x-ui.empty-state icon="check-circle"
            :title="$tampil === 'menunggu' ? 'Tidak ada pengajuan yang menunggu' : 'Belum ada riwayat verifikasi'"
            message="Pengajuan izin/sakit pengurus akan muncul di sini." />
    @else
        <div class="space-y-4">
            @foreach ($daftar as $absensi)
                @php($mahasiswa = $absensi->pengurus->mahasiswa)
                <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="font-bold text-stone-900">{{ $mahasiswa->nama }}
                                <span class="text-xs font-normal text-stone-500">{{ $mahasiswa->nim }}</span></p>
                            <p class="mt-0.5 flex flex-wrap items-center gap-1.5 text-xs text-stone-600">
                                <x-ui.badge :variant="$absensi->pengurus->jabatan->badge()">{{ $absensi->pengurus->jabatan->label() }}</x-ui.badge>
                                {{ $absensi->pengurus->divisi?->nama ?? ($absensi->pengurus->departemen?->kode ?? 'Pengurus Inti') }}
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <x-ui.badge :variant="$absensi->status->badge()" dot>{{ $absensi->status->label() }}</x-ui.badge>
                            <x-ui.badge :variant="$absensi->izin_status->badge()">{{ $absensi->izin_status->label() }}</x-ui.badge>
                        </div>
                    </div>

                    <dl class="mt-4 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-semibold text-stone-500">Rapat</dt>
                            <dd class="text-stone-900">{{ $absensi->rapat->judul }}<br>
                                <span class="text-xs text-stone-500">
                                    {{ $absensi->rapat->tanggal->locale('id')->translatedFormat('D, d M Y') }} &middot;
                                    {{ $absensi->rapat->waktuLabel() }}</span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-stone-500">Diajukan</dt>
                            <dd class="text-stone-900">
                                {{ $absensi->diajukan_at?->locale('id')->translatedFormat('d F Y, H:i') ?? '-' }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-semibold text-stone-500">Alasan</dt>
                            <dd class="whitespace-pre-line text-stone-900">{{ $absensi->keterangan }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold text-stone-500">Bukti</dt>
                            <dd>
                                @if ($absensi->bukti)
                                    <a href="{{ route('admin.izin.bukti', $absensi) }}" target="_blank" rel="noopener"
                                        class="font-semibold text-brand-700 hover:underline">Buka bukti</a>
                                @else
                                    -
                                @endif
                            </dd>
                        </div>
                        @if ($tampil === 'riwayat')
                            <div>
                                <dt class="text-xs font-semibold text-stone-500">Diputuskan</dt>
                                <dd class="text-stone-900">{{ $absensi->verifikator?->name ?? '-' }},
                                    {{ $absensi->diverifikasi_at?->locale('id')->translatedFormat('d F Y, H:i') }}
                                    @if ($absensi->catatan_verifikasi)
                                        <br><span class="text-xs text-red-600">Catatan: {{ $absensi->catatan_verifikasi }}</span>
                                    @endif
                                </dd>
                            </div>
                        @endif
                    </dl>

                    @if ($tampil === 'menunggu')
                        @can('verifikasiIzin', $absensi)
                            <div class="mt-5 flex flex-col gap-3 border-t border-stone-100 pt-4 sm:flex-row sm:items-start">
                                <form method="POST" action="{{ route('admin.izin.setujui', $absensi) }}">
                                    @csrf
                                    <x-ui.button type="submit">Setujui</x-ui.button>
                                </form>
                                <form method="POST" action="{{ route('admin.izin.tolak', $absensi) }}"
                                    class="flex flex-1 flex-col gap-2 sm:flex-row">
                                    @csrf
                                    <input type="text" name="catatan" required minlength="3" maxlength="255"
                                        placeholder="Catatan penolakan (wajib bila menolak)"
                                        class="form-control flex-1 py-2 text-sm">
                                    <x-ui.button type="submit" variant="outline">Tolak</x-ui.button>
                                </form>
                            </div>
                        @else
                            <p class="mt-4 border-t border-stone-100 pt-4 text-xs text-stone-500">Ini pengajuan Anda
                                sendiri. Verifikasi dilakukan oleh anggota Divisi PPO lain atau admin.</p>
                        @endcan
                    @endif
                </div>
            @endforeach
        </div>

        <x-ui.pagination :paginator="$daftar" />
    @endif
</x-layouts.admin>