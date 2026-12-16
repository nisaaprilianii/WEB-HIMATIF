<x-layouts.admin title="Konfirmasi Absensi">
    <x-admin.page-header title="Konfirmasi Kehadiran" :back="route('admin.absen.index')" />

    <x-admin.card class="mx-auto max-w-lg text-center">
        <p class="text-xs font-semibold text-stone-500">Anda akan dicatat hadir pada</p>
        <h2 class="mt-1 text-xl font-extrabold text-stone-900">{{ $rapat->judul }}</h2>
        <p class="mt-1 text-sm text-stone-600">
            {{ $rapat->tanggal->locale('id')->translatedFormat('l, d F Y') }} &middot; {{ $rapat->waktuLabel() }}</p>

        <div class="my-5 rounded-xl bg-stone-50 p-4 text-sm">
            Masuk sebagai <strong class="text-stone-900">{{ $pengurus->mahasiswa->nama }}</strong>
            <span class="text-stone-500">({{ $pengurus->jabatan->label() }})</span>
            <p class="mt-1 text-xs text-stone-500">Bukan Anda? Keluar dulu dan masuk dengan akun sendiri. Titip absen
                dicatat atas nama akun yang login.</p>
        </div>

        @if ($statusAkanDicatat === \App\Enums\StatusKehadiran::Terlambat)
            <div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                Rapat sudah berjalan lebih dari
                {{ config('himatif.absensi.toleransi_terlambat_menit') }} menit, kehadiran akan dicatat
                <strong>Terlambat</strong>.
            </div>
        @endif

        <form method="POST" action="{{ route('admin.absen.simpan', $rapat) }}">
            @csrf
            <input type="hidden" name="t" value="{{ $token }}">
            <x-ui.button type="submit" class="w-full">Catat Kehadiran Saya</x-ui.button>
        </form>
    </x-admin.card>
</x-layouts.admin>