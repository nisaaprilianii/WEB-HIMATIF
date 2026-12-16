<x-layouts.admin title="Berita Acara">
    <x-admin.page-header title="Berita Acara"
        subtitle="Notulen rapat yang sudah dikirim penulisnya dapat dibaca seluruh pengurus. Draft hanya terlihat oleh penulis." />

    @if ($rapats->isEmpty())
        <x-ui.empty-state icon="document" title="Belum ada berita acara"
            message="Berita acara akan tampil di sini setelah rapat berlangsung dan penulisnya mengirimkannya." />
    @else
        <div class="overflow-x-auto rounded-2xl border border-stone-200">
            <table class="w-full min-w-180 text-left text-sm">
                <thead class="bg-stone-50 text-xs font-bold tracking-wide text-stone-500 uppercase">
                    <tr>
                        <th class="px-5 py-3">Rapat</th>
                        <th class="px-5 py-3">Tanggal</th>
                        <th class="px-5 py-3">Penyelenggara</th>
                        <th class="px-5 py-3">Berita Acara</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach ($rapats as $rapat)
                        @php($ba = $rapat->beritaAcara)
                        <tr class="hover:bg-stone-50/60">
                            <td class="px-5 py-4">
                                <p class="font-bold text-stone-900">{{ $rapat->judul }}</p>
                                <div class="mt-1 flex flex-wrap items-center gap-2">
                                    <x-ui.badge :variant="$rapat->jenis->badge()">{{ $rapat->jenis->label() }}</x-ui.badge>
                                    <span class="text-xs text-stone-500">{{ $rapat->sasaranLabel() }}</span>
                                </div>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-stone-700">
                                {{ $rapat->tanggal->locale('id')->translatedFormat('D, d M Y') }}</td>
                            <td class="px-5 py-4 text-stone-600">{{ $rapat->penyelenggaraLabel() }}</td>
                            <td class="px-5 py-4">
                                @if ($ba)
                                    <x-ui.badge :variant="$ba->status->badge()" dot>{{ $ba->status->label() }}</x-ui.badge>
                                @else
                                    <x-ui.badge variant="neutral" dot>Belum dibuat</x-ui.badge>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                @if ($ba)
                                    @can('lihatBeritaAcara', $rapat)
                                        <x-ui.button :href="route('admin.berita-acara.show', $rapat)" variant="outline" size="sm">Baca</x-ui.button>
                                    @endcan
                                @endif
                                @can('tulisBeritaAcara', $rapat)
                                    @if (! $ba?->isTerkirim())
                                        <x-ui.button :href="route('admin.berita-acara.edit', $rapat)" size="sm">
                                            {{ $ba ? 'Lanjutkan' : 'Tulis' }}</x-ui.button>
                                    @endif
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <x-ui.pagination :paginator="$rapats" />
    @endif
</x-layouts.admin>