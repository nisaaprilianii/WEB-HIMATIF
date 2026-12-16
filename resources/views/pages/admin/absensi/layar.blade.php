<x-layouts.admin title="QR Absensi">
    <x-admin.page-header title="QR Absensi" :subtitle="$rapat->judul . ' · ' . $rapat->waktuLabel()"
        :back="route('admin.rapat.absensi.index', $rapat)" />

    @if (! $terbuka)
        <x-ui.empty-state icon="clock" title="Absensi belum/tidak dibuka"
            :message="'Absensi dibuka pukul ' . $rapat->bukaAbsensiAt()->format('H:i') . ' WIB (' . config('himatif.absensi.buka_sebelum_menit') . ' menit sebelum rapat) dan ditutup pukul ' . $rapat->selesaiAt()->format('H:i') . ' WIB.'" />
    @else
        <div class="mx-auto max-w-md rounded-3xl border border-stone-200 bg-white p-6 text-center shadow-sm"
            x-data="{
                svg: '', sisa: 0, hadir: 0, total: 0, galat: null, timer: null,
                durasi: @js(\App\Support\KodeAbsen::detikPerSlot()),
                async muat() {
                    clearTimeout(this.timer);
                    try {
                        const res = await fetch(@js(route('admin.rapat.absensi.qr', $rapat)), { headers: { 'Accept': 'application/json' } });
                        const data = await res.json();
                        if (!res.ok) { this.galat = data.pesan || 'Absensi tidak tersedia.'; this.svg = ''; return; }
                        this.galat = null; this.svg = data.svg; this.sisa = data.sisa; this.hadir = data.hadir; this.total = data.total;
                        this.timer = setTimeout(() => this.muat(), Math.min(Math.max(data.sisa, 1), 10) * 1000 + 300);
                    } catch (e) {
                        this.galat = 'Koneksi terputus, mencoba lagi...';
                        this.timer = setTimeout(() => this.muat(), 3000);
                    }
                },
                init() { this.muat(); setInterval(() => { if (this.sisa > 0) this.sisa--; }, 1000); },
            }">
            <p x-show="galat" x-cloak class="mb-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-900" x-text="galat"></p>

            <div x-html="svg" class="mx-auto aspect-square w-full max-w-80 [&>svg]:h-auto [&>svg]:w-full"></div>

            <div class="mx-auto mt-4 h-1.5 w-full max-w-80 overflow-hidden rounded-full bg-stone-100">
                <div class="h-full rounded-full bg-brand-500 transition-all duration-1000 ease-linear"
                    :style="'width:' + Math.min(100, sisa / durasi * 100) + '%'"></div>
            </div>

            <p class="mt-4 text-sm font-semibold text-stone-900">Scan dengan kamera HP, lalu tekan tombol konfirmasi.</p>
            <p class="mt-1 text-xs text-stone-500">QR berganti otomatis tiap {{ \App\Support\KodeAbsen::detikPerSlot() }}
                detik. Foto atau screenshot QR tidak akan berlaku lama.</p>

            <p class="mt-5 text-3xl font-extrabold text-stone-900">
                <span x-text="hadir"></span><span class="text-stone-400"> / </span><span x-text="total"></span>
                <span class="text-sm font-semibold text-stone-500">sudah hadir</span>
            </p>
        </div>
    @endif
</x-layouts.admin>