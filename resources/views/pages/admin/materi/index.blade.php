@php($adaFilter = array_filter($filter) !== [])

<x-layouts.admin title="Materi">
    <x-admin.page-header title="Materi"
        subtitle="Kelola data materi perkuliahan yang akan ditampilkan pada website HIMATIF.">
        <x-ui.button :href="route('admin.mata-kuliah.index')" variant="outline" icon="academic-cap">Mata Kuliah</x-ui.button>
        <x-ui.button :href="route('admin.materi.create')" icon="plus">Tambah Materi Baru</x-ui.button>
    </x-admin.page-header>

    {{-- Ringkasan --}}
    <div class="mb-6 grid grid-cols-2 gap-4 xl:grid-cols-4">
        @foreach ([['Total Materi', $statistik['total'], 'document', 'bg-stone-100 text-brand-800'], ['Published', $statistik['terbit'], 'check-circle', 'bg-brand-100 text-brand-800'], ['Draft', $statistik['draft'], 'pencil', 'bg-stone-100 text-stone-700'], ['Mata Kuliah Aktif', $statistik['mata_kuliah'], 'book-open', 'bg-brand-100 text-brand-800']] as [$label, $nilai, $ikon, $warna])
            <div class="flex items-start justify-between rounded-2xl border border-stone-200 bg-white p-5 shadow-sm">
                <div>
                    <p class="text-sm text-stone-500">{{ $label }}</p>
                    <p class="mt-1 text-3xl font-extrabold text-stone-900">{{ $nilai }}</p>
                </div>
                <span class="flex size-12 items-center justify-center rounded-xl {{ $warna }}"><x-ui.icon
                        :name="$ikon" class="size-6" /></span>
            </div>
        @endforeach
    </div>

    {{-- Filter --}}
    <form method="GET"
        class="mb-6 grid grid-cols-1 items-end gap-3 rounded-2xl border border-stone-200 bg-white p-4 shadow-sm sm:grid-cols-2 xl:grid-cols-[1.6fr_1fr_1fr_1fr_auto]">
        <div class="relative sm:col-span-2 xl:col-span-1">
            <label for="q" class="sr-only">Cari</label>
            <x-ui.icon name="search"
                class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-brand-700" />
            <input type="search" id="q" name="q" value="{{ $filter['q'] ?? '' }}"
                placeholder="Cari judul materi, mata kuliah, atau dosen..." class="form-control pl-10">
        </div>

        @foreach ([['name' => 'mata_kuliah', 'label' => 'Mata Kuliah', 'icon' => 'book-open', 'semua' => 'Semua MK', 'options' => $mataKuliahs], ['name' => 'semester', 'label' => 'Semester', 'icon' => 'academic-cap', 'semua' => 'Semua Semester', 'options' => collect(range(1, 8))->mapWithKeys(fn($s) => [$s => "Semester {$s}"])], ['name' => 'tahun', 'label' => 'Tahun Akademik', 'icon' => 'calendar', 'semua' => 'Semua Tahun', 'options' => $tahuns->mapWithKeys(fn($t) => [$t => $t])]] as $select)
            <div>
                <label for="{{ $select['name'] }}"
                    class="mb-1 block text-xs font-semibold text-stone-600">{{ $select['label'] }}</label>
                <div class="relative">
                    <x-ui.icon :name="$select['icon']"
                        class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-brand-700" />
                    <select id="{{ $select['name'] }}" name="{{ $select['name'] }}"
                        class="form-control appearance-none pr-9 pl-10">
                        <option value="">{{ $select['semua'] }}</option>
                        @foreach ($select['options'] as $value => $label)
                            <option value="{{ $value }}" @selected((string) ($filter[$select['name']] ?? '') === (string) $value)>{{ $label }}
                            </option>
                        @endforeach
                    </select>
                    <x-ui.icon name="chevron-down"
                        class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-stone-500" />
                </div>
            </div>
        @endforeach

        <div class="flex gap-2">
            <button type="submit"
                class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl border border-brand-200 bg-brand-100 px-5 py-2.5 text-sm font-semibold text-brand-800 transition-colors hover:bg-brand-200">
                <x-ui.icon name="funnel" class="size-4" /> Filter
            </button>
            @if ($adaFilter)
                <a href="{{ route('admin.materi.index') }}"
                    class="inline-flex items-center rounded-xl px-3 text-sm font-semibold text-stone-500 hover:text-brand-800">Reset</a>
            @endif
        </div>
    </form>

    {{-- Daftar --}}
    <section class="rounded-2xl border border-stone-200 bg-white shadow-sm">
        <header class="flex items-center gap-3 px-5 py-4 sm:px-6">
            <span class="flex size-10 items-center justify-center rounded-xl bg-brand-800 text-white"><x-ui.icon
                    name="menu" class="size-5" /></span>
            <div>
                <h2 class="text-lg font-bold text-stone-900">Daftar Materi</h2>
                <p class="text-xs text-stone-500">Menampilkan {{ $materis->count() }} dari {{ $materis->total() }}
                    berkas modul</p>
            </div>
        </header>

        @if ($materis->isEmpty())
            <div class="px-5 pb-6">
                @if ($adaFilter)
                    <x-ui.empty-state icon="search" title="Tidak ada yang cocok"
                        message="Coba kata kunci atau filter lain." />
                @else
                    <x-ui.empty-state icon="book-open" title="Belum ada materi"
                        message="Tambahkan mata kuliah terlebih dahulu, lalu unggah materinya.">
                        <x-ui.button :href="route('admin.materi.create')" icon="plus">Tambah Materi Baru</x-ui.button>
                    </x-ui.empty-state>
                @endif
            </div>
        @else
            <div class="overflow-x-auto rounded-b-2xl xl:overflow-visible">
                <table class="w-full min-w-260 text-left text-sm">
                    <thead class="bg-stone-50 text-xs tracking-wide text-stone-700 uppercase">
                        <tr>
                            <th class="px-5 py-3.5 font-bold">No.</th>
                            <th class="px-5 py-3.5 font-bold">Judul Materi</th>
                            <th class="px-5 py-3.5 font-bold">Mata Kuliah</th>
                            <th class="px-5 py-3.5 text-center font-bold">Semester</th>
                            <th class="px-5 py-3.5 font-bold">Tahun</th>
                            <th class="px-5 py-3.5 font-bold">Dosen</th>
                            <th class="px-5 py-3.5 text-center font-bold">File</th>
                            <th class="px-5 py-3.5 text-center font-bold">Status</th>
                            <th class="px-5 py-3.5 font-bold">Tanggal Upload</th>
                            <th class="px-5 py-3.5 text-center font-bold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($materis as $materi)
                            <tr class="hover:bg-stone-50/60">
                                <td class="px-5 py-3.5 text-stone-500">
                                    {{ str_pad($materis->firstItem() + $loop->index, 2, '0', STR_PAD_LEFT) }}</td>
                                <td class="max-w-56 px-5 py-3.5">
                                    <p class="font-semibold text-stone-900">{{ $materi->judul }}</p>
                                    <p class="line-clamp-1 text-xs text-stone-500">{{ $materi->deskripsi }}</p>
                                </td>
                                <td class="px-5 py-3.5 text-stone-700">{{ $materi->mataKuliah->nama }}</td>
                                <td class="px-5 py-3.5 text-center text-stone-700">{{ $materi->mataKuliah->semester }}
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-stone-700">{{ $materi->tahun_ajaran }}
                                </td>
                                <td class="px-5 py-3.5 text-stone-700">{{ $materi->dosen ?: '–' }}</td>
                                <td class="px-5 py-3.5 text-center">
                                    <x-ui.badge :variant="$materi->file_tipe === 'pdf' ? 'soft' : 'warning'">{{ strtoupper($materi->file_tipe) }}</x-ui.badge>
                                    <span
                                        class="mt-0.5 block text-[11px] text-stone-500">{{ $materi->ukuranTampil() }}</span>
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    <x-ui.badge dot :variant="$materi->isTerbit() ? 'success' : 'warning'">{{ $materi->status->label() }}</x-ui.badge>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span
                                        class="block text-stone-800">{{ $materi->created_at->translatedFormat('d M Y') }}</span>
                                    <span class="block text-xs text-stone-500">{{ $materi->created_at->format('H.i') }}
                                        · {{ $materi->jumlah_unduh }}× diunduh</span>
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    <x-admin.action-menu>
                                        <x-admin.action-menu.item :href="route('materi.show', $materi)" icon="eye" target="_blank">Lihat
                                            Detail</x-admin.action-menu.item>
                                        <x-admin.action-menu.item :href="route('admin.materi.edit', $materi)" icon="pencil">Edit
                                            Data</x-admin.action-menu.item>
                                        <x-admin.action-menu.item delete :href="route('admin.materi.destroy', $materi)" icon="trash"
                                            :confirm="'Hapus materi: ' . $materi->judul . '? File-nya ikut terhapus.'">Hapus Data</x-admin.action-menu.item>
                                    </x-admin.action-menu>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <x-ui.pagination :paginator="$materis" />
</x-layouts.admin>
