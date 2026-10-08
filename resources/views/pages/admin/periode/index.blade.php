<x-layouts.admin title="Sejarah & Periode">
    <x-admin.page-header title="Sejarah & Periode"
        subtitle="Kelola periode kepengurusan beserta sejarah, visi, dan misinya. Periode aktif menentukan data yang tampil di halaman publik.">
        <x-ui.button :href="route('admin.periode.create')" icon="plus">Tambah Periode</x-ui.button>
    </x-admin.page-header>

    @if ($periodes->isEmpty())
        <x-ui.empty-state icon="book-open" title="Belum ada periode"
            message="Tambahkan periode kepengurusan pertama. Periode pertama otomatis menjadi periode aktif.">
            <x-ui.button :href="route('admin.periode.create')">Tambah Periode</x-ui.button>
        </x-ui.empty-state>
    @else
        <div class="overflow-x-auto rounded-2xl border border-stone-200">
            <table class="w-full min-w-160 text-left text-sm">
                <thead class="bg-stone-50 text-xs font-bold tracking-wide text-stone-500 uppercase">
                    <tr>
                        <th class="px-5 py-3">Periode</th>
                        <th class="px-5 py-3">Masa Jabatan</th>
                        <th class="px-5 py-3">Kelengkapan</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach ($periodes as $periode)
                        <tr class="hover:bg-stone-50/60">
                            <td class="px-5 py-4">
                                <p class="font-bold text-stone-900">{{ $periode->nama }}</p>
                                @if ($periode->judul)
                                    <p class="text-xs text-stone-500">{{ $periode->judul }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-stone-600">
                                {{ $periode->tanggal_mulai->translatedFormat('d M Y') }} –
                                {{ $periode->tanggal_selesai->translatedFormat('d M Y') }}
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach (['Sejarah' => $periode->sejarah, 'Visi' => $periode->visi, 'Misi' => $periode->misi, 'Banner' => $periode->banner] as $label => $isi)
                                        <x-ui.badge :variant="filled($isi) ? 'success' : 'neutral'">{{ $label }}</x-ui.badge>
                                    @endforeach
                                    {{-- Sumber struktur: Data BPH menang dari arsip manual --}}
                                    @if ($periode->pengurus_count)
                                        <x-ui.badge variant="info">Data BPH ·
                                            {{ $periode->pengurus_count }}</x-ui.badge>
                                    @elseif ($periode->arsip_pengurus_count)
                                        <x-ui.badge variant="info">Arsip ·
                                            {{ $periode->arsip_pengurus_count }}</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="neutral">Struktur</x-ui.badge>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                @if ($periode->is_aktif)
                                    <x-ui.badge variant="solid">Aktif</x-ui.badge>
                                @else
                                    <form method="POST" action="{{ route('admin.periode.aktifkan', $periode) }}"
                                        onsubmit="return confirm(@js('Jadikan ' . $periode->nama . ' periode aktif? Periode aktif sebelumnya akan dinonaktifkan.'))">
                                        @csrf @method('PATCH')
                                        <button type="submit"
                                            class="text-xs font-semibold text-brand-700 hover:underline">Jadikan
                                            aktif</button>
                                    </form>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <x-ui.button :href="route('admin.periode.edit', $periode)" variant="outline" size="sm">Edit</x-ui.button>
                                @unless ($periode->is_aktif)
                                    <x-admin.delete-button :action="route('admin.periode.destroy', $periode)" :confirm="'Hapus periode ' . $periode->nama . '?'" />
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layouts.admin>
