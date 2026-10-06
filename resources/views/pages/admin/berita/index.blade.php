@php
    use App\Enums\StatusBerita;
    $adaFilter = array_filter($filter) !== [];
@endphp

<x-layouts.admin title="Berita">
    <x-admin.page-header title="Berita"
        subtitle="Kelola data berita dan informasi yang akan ditampilkan pada website HIMATIF.">
        <x-ui.button :href="route('admin.berita.create')" icon="plus">Tambah Berita Baru</x-ui.button>
    </x-admin.page-header>

    {{-- Filter --}}
    <form method="GET"
        class="mb-6 grid grid-cols-1 items-end gap-3 rounded-2xl border border-stone-200 bg-white p-4 shadow-sm sm:grid-cols-2 xl:grid-cols-[1.6fr_1fr_1fr_1fr_auto]">
        <div class="relative sm:col-span-2 xl:col-span-1">
            <label for="q" class="sr-only">Cari</label>
            <x-ui.icon name="search"
                class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-brand-700" />
            <input type="search" id="q" name="q" value="{{ $filter['q'] ?? '' }}"
                placeholder="Cari judul, ringkasan, kategori..." class="form-control pl-10">
        </div>

        @foreach ([['name' => 'kategori', 'label' => 'Kategori', 'icon' => 'calendar', 'semua' => 'Semua', 'options' => array_combine(config('himatif.kategori_berita'), config('himatif.kategori_berita'))], ['name' => 'status', 'label' => 'Status', 'icon' => 'check-circle', 'semua' => 'Semua', 'options' => ['terbit' => 'Published', 'terjadwal' => 'Terjadwal', 'draft' => 'Draft']], ['name' => 'urut', 'label' => 'Urutkan', 'icon' => 'funnel', 'semua' => null, 'options' => ['terbaru' => 'Terbaru', 'terlama' => 'Terlama', 'judul' => 'Judul A–Z']]] as $select)
            <div>
                <label for="{{ $select['name'] }}"
                    class="mb-1 block text-xs font-semibold text-stone-600">{{ $select['label'] }}</label>
                <div class="relative">
                    <x-ui.icon :name="$select['icon']"
                        class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-brand-700" />
                    <select id="{{ $select['name'] }}" name="{{ $select['name'] }}"
                        class="form-control appearance-none pr-9 pl-10">
                        @if ($select['semua'])
                            <option value="">{{ $select['semua'] }}</option>
                        @endif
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
                <a href="{{ route('admin.berita.index') }}"
                    class="inline-flex items-center rounded-xl px-3 text-sm font-semibold text-stone-500 hover:text-brand-800">Reset</a>
            @endif
        </div>
    </form>

    {{-- Daftar --}}
    <section class="rounded-2xl border border-stone-200 bg-white shadow-sm">
        <header class="flex flex-wrap items-center justify-between gap-2 px-5 py-4 sm:px-6">
            <h2 class="flex items-center gap-2.5 text-lg font-bold text-brand-800">
                <x-ui.icon name="menu" class="size-6" /> Daftar Berita
            </h2>
            @if ($beritas->total())
                <p class="text-sm text-stone-500">{{ $beritas->total() }} berita</p>
            @endif
        </header>

        @if ($beritas->isEmpty())
            <div class="px-5 pb-6">
                @if ($adaFilter)
                    <x-ui.empty-state icon="search" title="Tidak ada yang cocok"
                        message="Coba kata kunci atau filter lain." />
                @else
                    <x-ui.empty-state icon="newspaper" title="Belum ada berita"
                        message="Berita yang ditambahkan di sini akan tampil di beranda dan halaman Berita.">
                        <x-ui.button :href="route('admin.berita.create')" icon="plus">Tambah Berita Baru</x-ui.button>
                    </x-ui.empty-state>
                @endif
            </div>
        @else
            <div class="overflow-x-auto rounded-b-2xl xl:overflow-visible">
                <table class="w-full min-w-230 text-left text-sm">
                    <thead class="bg-brand-100 text-xs tracking-wide text-stone-900 uppercase">
                        <tr>
                            <th class="px-5 py-3.5 font-bold">No.</th>
                            <th class="px-5 py-3.5 font-bold">Thumbnail</th>
                            <th class="px-5 py-3.5 font-bold">Judul Berita</th>
                            <th class="px-5 py-3.5 text-center font-bold">Kategori</th>
                            <th class="px-5 py-3.5 font-bold">Tanggal Publish</th>
                            <th class="px-5 py-3.5 text-center font-bold">Status</th>
                            <th class="px-5 py-3.5 text-center font-bold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($beritas as $berita)
                            @php
                                [$status, $warna] = match (true) {
                                    $berita->status === StatusBerita::Draft => ['Draft', 'warning'],
                                    $berita->isTerjadwal() => ['Terjadwal', 'info'],
                                    default => ['Published', 'success'],
                                };
                            @endphp
                            <tr class="hover:bg-stone-50/60">
                                <td class="px-5 py-3 text-stone-500">
                                    {{ str_pad($beritas->firstItem() + $loop->index, 2, '0', STR_PAD_LEFT) }}</td>
                                <td class="px-5 py-3">
                                    <img src="{{ $berita->thumbnailUrl() }}" alt=""
                                        class="aspect-video w-20 rounded-lg border border-stone-200 object-cover"
                                        loading="lazy">
                                </td>
                                <td class="max-w-xs px-5 py-3 font-semibold text-stone-900">{{ $berita->judul }}</td>
                                <td class="px-5 py-3 text-center"><x-ui.badge dot
                                        :variant="$berita->warnaKategori()">{{ $berita->kategori }}</x-ui.badge></td>
                                <td class="px-5 py-3 whitespace-nowrap">
                                    <span
                                        class="block text-stone-800">{{ $berita->diterbitkan_at->translatedFormat('d M Y') }}</span>
                                    <span
                                        class="block text-xs text-stone-500">{{ $berita->diterbitkan_at->format('H.i') }}</span>
                                </td>
                                <td class="px-5 py-3 text-center"><x-ui.badge dot
                                        :variant="$warna">{{ $status }}</x-ui.badge></td>
                                <td class="px-5 py-3 text-center">
                                    <x-admin.action-menu>
                                        <x-admin.action-menu.item :href="route('berita.show', $berita)" icon="eye" target="_blank">Lihat
                                            Detail</x-admin.action-menu.item>
                                        <x-admin.action-menu.item :href="route('admin.berita.edit', $berita)" icon="pencil">Edit
                                            Data</x-admin.action-menu.item>
                                        <x-admin.action-menu.item delete :href="route('admin.berita.destroy', $berita)" icon="trash"
                                            :confirm="'Hapus berita: ' . $berita->judul . '?'">Hapus Data</x-admin.action-menu.item>
                                    </x-admin.action-menu>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <x-ui.pagination :paginator="$beritas" />
</x-layouts.admin>
