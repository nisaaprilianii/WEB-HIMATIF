@include('pages.admin.berita-acara._gaya')

<x-layouts.admin :title="'Berita Acara: ' . $rapat->judul">
    <x-admin.page-header :title="'Berita Acara: ' . $rapat->judul" :back="route('admin.berita-acara.index')">
        @can('view', $rapat)
            <x-ui.button :href="route('admin.rapat.show', $rapat)" variant="outline" icon="clock">Detail Rapat</x-ui.button>
        @endcan
        @if ($ba)
            <x-ui.button :href="route('admin.berita-acara.pdf', $rapat)" variant="outline" icon="document">Unduh PDF</x-ui.button>
            <x-ui.button :href="route('admin.berita-acara.word', $rapat)" variant="outline" icon="document">Unduh Word</x-ui.button>
        @endif
        @if ($bisaMenulis && $ba)
            @if ($ba->isTerkirim())
                <form method="POST" action="{{ route('admin.berita-acara.tarik', $rapat) }}"
                    onsubmit="return confirm(@js('Tarik kembali ke draft? Berita acara tidak akan terlihat oleh pengurus lain sampai dikirim lagi.'))">
                    @csrf
                    <x-ui.button type="submit" variant="outline">Tarik ke Draft</x-ui.button>
                </form>
            @else
                <x-ui.button :href="route('admin.berita-acara.edit', $rapat)" icon="pencil">Lanjutkan Menulis</x-ui.button>
            @endif
        @endif
    </x-admin.page-header>

    @if (! $ba)
        <x-ui.empty-state icon="document" title="Berita acara belum dibuat"
            message="Penulis berita acara rapat ini belum menyusun notulennya.">
            @if ($bisaMenulis)
                <x-ui.button :href="route('admin.berita-acara.edit', $rapat)" icon="plus">Tulis Berita Acara</x-ui.button>
            @endif
        </x-ui.empty-state>
    @else
        <div class="mb-4 flex flex-wrap items-center gap-3 text-xs text-stone-500">
            <x-ui.badge :variant="$ba->status->badge()" dot>{{ $ba->status->label() }}</x-ui.badge>
            <span>Ditulis oleh <strong class="text-stone-700">{{ $ba->penulis?->name ?? '-' }}</strong></span>
            @if ($ba->isTerkirim())
                <span>Dikirim {{ $ba->disubmit_at->locale('id')->translatedFormat('d F Y, H:i') }}
                    oleh {{ $ba->pengirim?->name ?? '-' }}</span>
            @else
                <span>Draft ini hanya terlihat oleh penulis.</span>
            @endif
        </div>

        @if ($bisaMenulis && ! $ba->isTerkirim())
            @php
                $catatan = array_filter([
                    blank($rapat->deskripsi) ? 'Perihal rapat belum diisi di form rapat.' : null,
                    $d['hasil'] === '' ? 'Hasil kegiatan belum ditulis.' : null,
                    $d['peserta'] === [] ? 'Belum ada peserta yang tercatat hadir di absensi.' : null,
                ]);
            @endphp
            @if ($catatan)
                <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                    <p class="font-semibold">Periksa sebelum mengirim:</p>
                    <ul class="mt-1 list-disc pl-5">
                        @foreach ($catatan as $baris)
                            <li>{{ $baris }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        @endif

        <div class="overflow-x-auto rounded-2xl bg-stone-200/60 p-4 sm:p-8">
            <div class="ba ba-kertas">
                @include('pages.admin.berita-acara._kop', ['d' => $d])
                @include('pages.admin.berita-acara._isi', ['d' => $d])
            </div>
        </div>
    @endif
</x-layouts.admin>