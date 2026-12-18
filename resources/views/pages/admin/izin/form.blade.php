@php
    $statusAwal = in_array($absensi?->status?->value, ['izin', 'sakit'], true) ? $absensi->status->value : 'izin';
    $menunggu = $absensi?->izin_status === \App\Enums\StatusIzin::Menunggu;
@endphp

<x-layouts.admin title="Ajukan Izin">
    <x-admin.page-header title="Ajukan Izin / Sakit"
        :subtitle="$rapat->judul . ' · ' . $rapat->tanggal->locale('id')->translatedFormat('d F Y') . ' · ' . $rapat->waktuLabel()"
        :back="route('admin.absen.index')" />

    <x-admin.card title="Pengajuan" class="max-w-2xl">
        <div class="mb-5 rounded-xl bg-stone-50 p-4 text-sm text-stone-700">
            Pengajuan diverifikasi oleh <strong>{{ config('himatif.izin.verifikator_divisi') }}</strong>. Bukti wajib
            dilampirkan dan hanya bisa dilihat oleh Anda dan verifikator. Pengajuan masih bisa dikirim sampai
            {{ $rapat->batasPengajuanIzin()->locale('id')->translatedFormat('d F Y, H:i') }} WIB.
        </div>

        @if ($absensi?->izin_status === \App\Enums\StatusIzin::Ditolak)
            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-900">
                <p class="font-semibold">Pengajuan sebelumnya ditolak.</p>
                <p class="mt-1">{{ $absensi->catatan_verifikasi }}</p>
            </div>
        @endif

        @if ($menunggu)
            <div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                Anda sudah mengajukan dan sedang menunggu verifikasi. Mengirim ulang akan <strong>mengganti</strong>
                pengajuan sebelumnya.
            </div>
        @endif

        <form method="POST" enctype="multipart/form-data" action="{{ route('admin.absen.izin.store', $rapat) }}"
            class="space-y-5">
            @csrf

            <x-form.select name="jenis" label="Jenis" :options="['izin' => 'Izin', 'sakit' => 'Sakit']" :value="$statusAwal" required />

            <x-form.textarea name="alasan" label="Alasan" rows="4" :value="$absensi?->keterangan" required
                hint="Jelaskan singkat alasan Anda tidak bisa hadir." />

            <div class="space-y-1.5">
                <label for="bukti" class="block text-sm font-semibold text-stone-900">Bukti <span
                        class="text-red-600">*</span></label>
                <input type="file" id="bukti" name="bukti" accept="image/png,image/jpeg,application/pdf" required
                    class="form-control">
                <p class="text-xs text-stone-500">Surat izin, surat dokter, atau dokumen pendukung lain. JPG/PNG/PDF,
                    maksimal 5 MB.</p>
                @error('bukti')
                    <p class="text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <x-ui.button type="submit" class="w-full">{{ $menunggu ? 'Ganti Pengajuan' : 'Kirim Pengajuan' }}</x-ui.button>
        </form>

        @if ($menunggu)
            <form method="POST" action="{{ route('admin.absen.izin.destroy', $rapat) }}" class="mt-3"
                onsubmit="return confirm(@js('Batalkan pengajuan izin ini?'))">
                @csrf
                @method('DELETE')
                <x-ui.button type="submit" variant="outline" class="w-full">Batalkan Pengajuan</x-ui.button>
            </form>
        @endif
    </x-admin.card>
</x-layouts.admin>