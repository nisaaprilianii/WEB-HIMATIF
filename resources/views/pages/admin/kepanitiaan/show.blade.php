@include('pages.admin.berita-acara._gaya')
@include('pages.admin.kepanitiaan._gaya')

<x-layouts.admin :title="'Kepanitiaan: ' . $pk->nama">
    <x-admin.page-header :title="'Kepanitiaan: ' . $pk->nama" :back="route('admin.program-kerja.show', $pk)">
        <x-ui.button :href="route('admin.kepanitiaan.pdf', $pk)" variant="outline" icon="download">PDF</x-ui.button>
        <x-ui.button :href="route('admin.kepanitiaan.word', $pk)" variant="outline" icon="download">Word</x-ui.button>

        @if ($bisaKelola)
            @if ($kp->isDibagikan())
                <form method="POST" action="{{ route('admin.kepanitiaan.tarik', $pk) }}"
                    onsubmit="return confirm(@js('Tarik ke Draft? Daftar tidak akan terlihat oleh BPH lain sampai dibagikan lagi.'))">
                    @csrf
                    <x-ui.button type="submit" variant="outline">Tarik ke Draft</x-ui.button>
                </form>
            @else
                <x-ui.button :href="route('admin.kepanitiaan.edit', $pk)" variant="outline" icon="pencil">Edit</x-ui.button>
                <form method="POST" action="{{ route('admin.kepanitiaan.bagikan', $pk) }}"
                    onsubmit="return confirm(@js('Bagikan daftar kepanitiaan ke seluruh BPH?'))">
                    @csrf
                    <x-ui.button type="submit" icon="send">Bagikan ke BPH</x-ui.button>
                </form>
                <form method="POST" action="{{ route('admin.kepanitiaan.destroy', $pk) }}"
                    onsubmit="return confirm(@js('Hapus daftar kepanitiaan ini?'))">
                    @csrf
                    @method('DELETE')
                    <x-ui.button type="submit" variant="outline">Hapus</x-ui.button>
                </form>
            @endif
        @endif
    </x-admin.page-header>

    <div class="mb-4 flex flex-wrap items-center gap-3 text-xs text-stone-500">
        <x-ui.badge :variant="$kp->status->badge()" dot>{{ $kp->status->label() }}</x-ui.badge>
        @if ($kp->isDibagikan())
            <span>Dibagikan {{ $kp->dibagikan_at->locale('id')->translatedFormat('d F Y, H:i') }}</span>
        @else
            <span>Pratinjau: draft ini hanya terlihat oleh pengelola. Tampilan di bawah sama dengan hasil ekspor.</span>
        @endif
    </div>

    {{-- KODE BARUNYA DI SINI --}}
    @if ($bisaKelola && !$kp->isDibagikan() && $d['catatan'])
        <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <p class="font-semibold">Periksa sebelum dibagikan:</p>
            <ul class="mt-1 list-disc pl-5">
                @foreach ($d['catatan'] as $baris)
                    <li>{{ $baris }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="overflow-x-auto pb-4">
        <div class="ba-kertas">
            @include('pages.admin.kepanitiaan._isi', ['d' => $d])
        </div>
    </div>
</x-layouts.admin>
