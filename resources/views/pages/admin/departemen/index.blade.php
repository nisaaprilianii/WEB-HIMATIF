<x-layouts.admin title="Departemen">
    <x-admin.page-header title="Departemen & Divisi"
        subtitle="Struktur departemen yang tampil di halaman Sejarah dan dipakai untuk pembagian hak akses pengurus.">
        <x-ui.button :href="route('admin.departemen.create')" icon="plus">Tambah Departemen</x-ui.button>
    </x-admin.page-header>

    @if ($departemens->isEmpty())
        <x-ui.empty-state icon="users" title="Belum ada departemen"
            message="Tambahkan departemen pertama, lalu divisinya." />
    @else
        <div class="overflow-x-auto rounded-2xl border border-stone-200">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead class="bg-stone-50 text-xs font-bold tracking-wide text-stone-500 uppercase">
                    <tr>
                        <th class="px-5 py-3">#</th>
                        <th class="px-5 py-3">Departemen</th>
                        <th class="px-5 py-3">Divisi</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach ($departemens as $departemen)
                        <tr class="hover:bg-stone-50/60">
                            <td class="px-5 py-4 text-stone-400">{{ $departemen->urutan }}</td>
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $departemen->logoUrl() }}" alt=""
                                        class="size-10 rounded-full border border-stone-200 object-contain p-0.5">
                                    <div>
                                        <p class="font-bold text-stone-900">{{ $departemen->kode }}</p>
                                        <p class="text-xs text-stone-500">{{ $departemen->nama }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-stone-600">{{ $departemen->divisis_count }} divisi</td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <x-ui.button :href="route('admin.departemen.edit', $departemen)" variant="outline" size="sm">Edit</x-ui.button>
                                <x-admin.delete-button :action="route('admin.departemen.destroy', $departemen)" :confirm="'Hapus departemen ' . $departemen->kode . ' beserta seluruh divisinya?'" />
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layouts.admin>
