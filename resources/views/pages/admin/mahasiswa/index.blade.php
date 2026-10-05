@php
    use App\Models\Mahasiswa;
    $adaFilter = array_filter($filter) !== [];
@endphp

<x-layouts.admin title="Data Mahasiswa">
    <x-admin.page-header title="Data Mahasiswa"
        subtitle="Kelola data mahasiswa Teknik Informatika yang terdaftar dalam sistem HIMATIF.">
        <x-ui.button :href="route('admin.mahasiswa.impor')" variant="outline" icon="upload">Impor</x-ui.button>
        <x-ui.button :href="route('admin.mahasiswa.ekspor', $filter)" variant="outline" icon="download">Ekspor</x-ui.button>
        <x-ui.button :href="route('admin.mahasiswa.create')" icon="plus">Tambah Mahasiswa</x-ui.button>
    </x-admin.page-header>

    {{-- Filter --}}
    <form method="GET"
        class="mb-6 grid grid-cols-1 items-end gap-3 rounded-2xl border border-stone-200 bg-white p-4 shadow-sm sm:grid-cols-2 xl:grid-cols-[1.6fr_1fr_1fr_1fr_auto]">
        <div class="relative sm:col-span-2 xl:col-span-1">
            <label for="q" class="sr-only">Cari</label>
            <x-ui.icon name="search"
                class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-brand-700" />
            <input type="search" id="q" name="q" value="{{ $filter['q'] ?? '' }}"
                placeholder="Cari nama, NIM, atau email..." class="form-control pl-10">
        </div>

        @foreach ([['name' => 'angkatan', 'label' => 'Angkatan', 'icon' => 'calendar', 'options' => $angkatans->mapWithKeys(fn($a) => [$a => $a])], ['name' => 'kelas', 'label' => 'Kelas', 'icon' => 'academic-cap', 'options' => $kelases->mapWithKeys(fn($k) => [$k => $k])], ['name' => 'keterangan', 'label' => 'Keterangan', 'icon' => 'shield-check', 'options' => Mahasiswa::FILTER_KETERANGAN]] as $select)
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
                <a href="{{ route('admin.mahasiswa.index') }}"
                    class="inline-flex items-center rounded-xl px-3 text-sm font-semibold text-stone-500 hover:text-brand-800"
                    title="Hapus filter">Reset</a>
            @endif
        </div>
    </form>

    {{-- Daftar --}}
    <section class="rounded-2xl border border-stone-200 bg-white shadow-sm">
        <header class="flex flex-wrap items-center justify-between gap-2 px-5 py-4 sm:px-6">
            <h2 class="flex items-center gap-2.5 text-lg font-bold text-stone-900">
                <x-ui.icon name="user-group" class="size-6 text-brand-700" /> Daftar Mahasiswa
            </h2>
            @if ($mahasiswas->total())
                <p class="text-sm text-stone-500">{{ number_format($mahasiswas->total(), 0, ',', '.') }} mahasiswa</p>
            @endif
        </header>

        @if ($mahasiswas->isEmpty())
            <div class="px-5 pb-6">
                @if ($adaFilter)
                    <x-ui.empty-state icon="search" title="Tidak ada yang cocok"
                        message="Coba kata kunci atau filter lain." />
                @else
                    <x-ui.empty-state icon="user-group" title="Belum ada data mahasiswa"
                        message="Impor daftar mahasiswa dari Excel, atau tambahkan satu per satu.">
                        <x-ui.button :href="route('admin.mahasiswa.impor')" icon="upload">Impor dari Excel</x-ui.button>
                    </x-ui.empty-state>
                @endif
            </div>
        @else
            {{-- Scroll horizontal hanya di layar kecil; di desktop menu ⋮ boleh keluar kotak tabel. --}}
            <div class="overflow-x-auto rounded-b-2xl xl:overflow-visible">
                <table class="w-full min-w-225 text-left text-sm">
                    <thead class="bg-brand-100 text-stone-900">
                        <tr>
                            <th class="px-5 py-3.5 font-bold">No.</th>
                            <th class="px-5 py-3.5 font-bold">Nama Mahasiswa</th>
                            <th class="px-5 py-3.5 font-bold">NIM</th>
                            <th class="px-5 py-3.5 font-bold">Angkatan</th>
                            <th class="px-5 py-3.5 font-bold">Kelas</th>
                            <th class="px-5 py-3.5 font-bold">Email</th>
                            <th class="px-5 py-3.5 font-bold">Keterangan</th>
                            <th class="px-5 py-3.5 text-center font-bold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($mahasiswas as $mahasiswa)
                            <tr class="hover:bg-stone-50/60">
                                <td class="px-5 py-3.5 text-stone-500">
                                    {{ str_pad($mahasiswas->firstItem() + $loop->index, 2, '0', STR_PAD_LEFT) }}</td>
                                <td class="px-5 py-3.5 font-medium text-stone-900">{{ $mahasiswa->nama }}</td>
                                <td class="px-5 py-3.5 text-stone-700 tabular-nums">{{ $mahasiswa->nim }}</td>
                                <td class="px-5 py-3.5 text-stone-700">{{ $mahasiswa->angkatan }}</td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-stone-700">{{ $mahasiswa->kelas ?? '–' }}
                                </td>
                                <td class="px-5 py-3.5 text-stone-700">{{ $mahasiswa->email ?? '–' }}</td>
                                <td class="px-5 py-3.5">
                                    @php($keterangan = $mahasiswa->keterangan())
                                    <x-ui.badge dot :variant="$keterangan['badge']">{{ $keterangan['label'] }}</x-ui.badge>
                                    @if ($mahasiswa->sertifikat_status === App\Enums\StatusSertifikat::Menunggu)
                                        <span class="mt-1 block text-[11px] font-semibold text-brand-700">Sertifikat
                                            perlu diverifikasi</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    <x-admin.action-menu>
                                        <x-admin.action-menu.item :href="route('admin.mahasiswa.show', $mahasiswa)" icon="eye">Lihat
                                            Detail</x-admin.action-menu.item>
                                        <x-admin.action-menu.item :href="route('admin.mahasiswa.edit', $mahasiswa)" icon="pencil">Edit
                                            Data</x-admin.action-menu.item>
                                        @unless ($mahasiswa->user_id || $mahasiswa->pengurus_exists)
                                            <x-admin.action-menu.item delete :href="route('admin.mahasiswa.destroy', $mahasiswa)" icon="trash"
                                                :confirm="'Hapus ' . $mahasiswa->nama . ' (' . $mahasiswa->nim . ')?'">Hapus Data</x-admin.action-menu.item>
                                        @endunless
                                    </x-admin.action-menu>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <x-ui.pagination :paginator="$mahasiswas" />
</x-layouts.admin>
