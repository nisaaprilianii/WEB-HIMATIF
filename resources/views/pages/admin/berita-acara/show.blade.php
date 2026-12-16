<x-layouts.admin :title="'Berita Acara: ' . $rapat->judul">
    <x-admin.page-header :title="'Berita Acara: ' . $rapat->judul" :back="route('admin.berita-acara.index')">
        @can('view', $rapat)
            <x-ui.button :href="route('admin.rapat.show', $rapat)" variant="outline" icon="clock">Detail Rapat</x-ui.button>
        @endcan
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

    <x-admin.card class="mb-6">
        <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2 xl:grid-cols-4">
            <div>
                <dt class="text-xs font-semibold text-stone-500">Tanggal</dt>
                <dd class="font-semibold text-stone-900">
                    {{ $rapat->tanggal->locale('id')->translatedFormat('l, d F Y') }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold text-stone-500">Waktu</dt>
                <dd class="font-semibold text-stone-900">{{ $rapat->waktuLabel() }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold text-stone-500">Jenis / peserta</dt>
                <dd class="text-stone-900">{{ $rapat->jenis->label() }} &middot; {{ $rapat->sasaranLabel() }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold text-stone-500">Penyelenggara</dt>
                <dd class="text-stone-900">{{ $rapat->penyelenggaraLabel() }}</dd>
            </div>
        </dl>
    </x-admin.card>

    @if (! $ba)
        <x-ui.empty-state icon="document" title="Berita acara belum dibuat"
            message="Penulis berita acara rapat ini belum menyusun notulennya.">
            @if ($bisaMenulis)
                <x-ui.button :href="route('admin.berita-acara.edit', $rapat)" icon="plus">Tulis Berita Acara</x-ui.button>
            @endif
        </x-ui.empty-state>
    @else
        <x-admin.card :title="'Isi Berita Acara'" class="max-w-4xl">
            <div class="mb-6 flex flex-wrap items-center gap-3 text-xs text-stone-500">
                <x-ui.badge :variant="$ba->status->badge()" dot>{{ $ba->status->label() }}</x-ui.badge>
                <span>Ditulis oleh <strong class="text-stone-700">{{ $ba->penulis?->name ?? '-' }}</strong></span>
                @if ($ba->isTerkirim())
                    <span>Dikirim {{ $ba->disubmit_at->locale('id')->translatedFormat('d F Y, H:i') }}
                        oleh {{ $ba->pengirim?->name ?? '-' }}</span>
                @else
                    <span>Draft ini hanya terlihat oleh penulis.</span>
                @endif
            </div>

            <div class="space-y-6 text-sm">
                <section>
                    <h3 class="mb-1.5 text-xs font-bold tracking-wide text-stone-500 uppercase">Pembahasan</h3>
                    <p class="whitespace-pre-line text-stone-900">{{ $ba->pembahasan ?: '-' }}</p>
                </section>
                <section>
                    <h3 class="mb-1.5 text-xs font-bold tracking-wide text-stone-500 uppercase">Keputusan</h3>
                    <p class="whitespace-pre-line text-stone-900">{{ $ba->keputusan ?: '-' }}</p>
                </section>
                <section>
                    <h3 class="mb-1.5 text-xs font-bold tracking-wide text-stone-500 uppercase">Tindak Lanjut</h3>
                    <p class="whitespace-pre-line text-stone-900">{{ $ba->tindak_lanjut ?: '-' }}</p>
                </section>
            </div>
        </x-admin.card>
    @endif
</x-layouts.admin>