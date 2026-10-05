@php
    use App\Enums\Jabatan;
    $adaFilter = array_filter($filter) !== [];
@endphp

<x-layouts.admin title="Data BPH">
    <x-admin.page-header title="Data BPH"
        subtitle="Kelola data pengurus HIMATIF berdasarkan periode, jabatan, departemen, dan divisi.">
        <x-ui.button :href="route('admin.bph.create')" icon="plus">Tambah Data BPH</x-ui.button>
    </x-admin.page-header>

    {{-- Filter --}}
    <form method="GET"
        class="mb-6 grid grid-cols-1 items-end gap-3 rounded-2xl border border-stone-200 bg-white p-4 shadow-sm sm:grid-cols-2 xl:grid-cols-[1.6fr_1fr_1fr_1fr_auto]">
        <div class="relative sm:col-span-2 xl:col-span-1">
            <label for="q" class="sr-only">Cari</label>
            <x-ui.icon name="search"
                class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-brand-700" />
            <input type="search" id="q" name="q" value="{{ $filter['q'] ?? '' }}"
                placeholder="Cari nama, NIM..." class="form-control pl-10">
        </div>

        @foreach ([['name' => 'periode', 'label' => 'Periode', 'icon' => 'calendar', 'options' => $periodes], ['name' => 'departemen', 'label' => 'Departemen', 'icon' => 'user-group', 'options' => $departemens], ['name' => 'jabatan', 'label' => 'Jabatan', 'icon' => 'briefcase', 'options' => Jabatan::options()]] as $select)
            <div>
                <label for="{{ $select['name'] }}"
                    class="mb-1 block text-xs font-semibold text-stone-600">{{ $select['label'] }}</label>
                <div class="relative">
                    <x-ui.icon :name="$select['icon']"
                        class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-brand-700" />
                    <select id="{{ $select['name'] }}" name="{{ $select['name'] }}"
                        class="form-control appearance-none pr-9 pl-10">
                        <option value="">Semua</option>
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
                <a href="{{ route('admin.bph.index') }}"
                    class="inline-flex items-center rounded-xl px-3 text-sm font-semibold text-stone-500 hover:text-brand-800">Reset</a>
            @endif
        </div>
    </form>

    {{-- Daftar --}}
    <section class="rounded-2xl border border-stone-200 bg-white shadow-sm">
        <header class="flex flex-wrap items-center justify-between gap-2 px-5 py-4 sm:px-6">
            <h2 class="flex items-center gap-2.5 text-lg font-bold text-stone-900">
                <x-ui.icon name="users" class="size-6 text-brand-700" /> Daftar BPH
            </h2>
            @if ($penguruses->total())
                <p class="text-sm text-stone-500">{{ $penguruses->total() }} pengurus</p>
            @endif
        </header>

        @if ($penguruses->isEmpty())
            <div class="px-5 pb-6">
                @if ($adaFilter)
                    <x-ui.empty-state icon="search" title="Tidak ada yang cocok"
                        message="Coba kata kunci atau filter lain." />
                @else
                    <x-ui.empty-state icon="users" title="Belum ada data BPH"
                        message="Tambahkan pengurus dari Data Mahasiswa atau isi manual.">
                        <x-ui.button :href="route('admin.bph.create')" icon="plus">Tambah Data BPH</x-ui.button>
                    </x-ui.empty-state>
                @endif
            </div>
        @else
            <div class="overflow-x-auto rounded-b-2xl xl:overflow-visible">
                <table class="w-full min-w-240 text-left text-sm">
                    <thead class="bg-brand-100 text-stone-900">
                        <tr>
                            <th class="px-5 py-3.5 font-bold">No.</th>
                            <th class="px-5 py-3.5 font-bold">Foto</th>
                            <th class="px-5 py-3.5 font-bold">Nama Mahasiswa</th>
                            <th class="px-5 py-3.5 font-bold">NIM</th>
                            <th class="px-5 py-3.5 font-bold">Jabatan</th>
                            <th class="px-5 py-3.5 font-bold">Departemen</th>
                            <th class="px-5 py-3.5 font-bold">Periode</th>
                            <th class="px-5 py-3.5 font-bold">Status</th>
                            <th class="px-5 py-3.5 text-center font-bold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($penguruses as $pengurus)
                            <tr class="hover:bg-stone-50/60">
                                <td class="px-5 py-3 text-stone-500">
                                    {{ str_pad($penguruses->firstItem() + $loop->index, 2, '0', STR_PAD_LEFT) }}</td>
                                <td class="px-5 py-3"><x-admin.avatar :src="$pengurus->fotoUrl()" /></td>
                                <td class="px-5 py-3 font-medium text-stone-900">{{ $pengurus->mahasiswa->nama }}</td>
                                <td class="px-5 py-3 text-stone-700 tabular-nums">{{ $pengurus->mahasiswa->nim }}</td>
                                <td class="px-5 py-3"><x-ui.badge
                                        :variant="$pengurus->jabatan->badge()">{{ $pengurus->jabatan->label() }}</x-ui.badge></td>
                                <td class="px-5 py-3">
                                    @if ($pengurus->departemen)
                                        <x-ui.badge>{{ $pengurus->departemen->kode }}</x-ui.badge>
                                        @if ($pengurus->divisi)
                                            <span
                                                class="mt-1 block text-xs whitespace-nowrap text-stone-500">{{ $pengurus->divisi->nama }}</span>
                                        @endif
                                    @else
                                        <span class="text-stone-400">–</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 whitespace-nowrap text-stone-700">{{ $pengurus->periode->nama }}
                                </td>
                                <td class="px-5 py-3">
                                    <x-ui.badge dot
                                        :variant="$pengurus->is_aktif ? 'success' : 'neutral'">{{ $pengurus->is_aktif ? 'Aktif' : 'Tidak Aktif' }}</x-ui.badge>
                                </td>
                                <td class="px-5 py-3 text-center">
                                    <x-admin.action-menu>
                                        <x-admin.action-menu.item :href="route('admin.bph.show', $pengurus)" icon="eye">Lihat
                                            Detail</x-admin.action-menu.item>
                                        <x-admin.action-menu.item :href="route('admin.bph.edit', $pengurus)" icon="pencil">Edit
                                            Data</x-admin.action-menu.item>
                                        <x-admin.action-menu.item delete :href="route('admin.bph.destroy', $pengurus)" icon="trash"
                                            :confirm="'Hapus ' . $pengurus->mahasiswa->nama . ' dari Data BPH?'">Hapus Data</x-admin.action-menu.item>
                                    </x-admin.action-menu>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <x-ui.pagination :paginator="$penguruses" />
</x-layouts.admin>
