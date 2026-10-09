@php
    use App\Enums\StatusAspirasi;

    $adaFilter = array_filter($filter) !== [];
    $lihatIdentitas = auth()->user()->can('lihat-identitas-aspirasi');
@endphp

<x-layouts.admin title="Aspirasi">
    <x-admin.page-header title="Aspirasi"
        subtitle="Tinjau dan tanggapi aspirasi yang dikirim mahasiswa melalui website HIMATIF." />

    {{-- Ringkasan (klik = filter status) --}}
    <div class="mb-6 grid grid-cols-2 gap-4 xl:grid-cols-4">
        @foreach ([['Total Aspirasi', $statistik['total'], 'chat', 'bg-stone-100 text-brand-800', null], ['Baru', $statistik['baru'], 'bell', 'bg-amber-100 text-amber-800', 'baru'], ['Diproses', $statistik['diproses'], 'clock', 'bg-blue-50 text-blue-700', 'diproses'], ['Selesai / Ditolak', $statistik['selesai'], 'check-circle', 'bg-emerald-100 text-emerald-700', 'selesai']] as [$label, $nilai, $ikon, $warna, $status])
            <a href="{{ route('admin.aspirasi.index', $status ? ['status' => $status] : []) }}"
                class="flex items-start justify-between rounded-2xl border border-stone-200 bg-white p-5 shadow-sm transition-colors hover:border-brand-300">
                <div>
                    <p class="text-sm text-stone-500">{{ $label }}</p>
                    <p class="mt-1 text-3xl font-extrabold text-stone-900">{{ $nilai }}</p>
                </div>
                <span class="flex size-12 items-center justify-center rounded-xl {{ $warna }}"><x-ui.icon
                        :name="$ikon" class="size-6" /></span>
            </a>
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
                class="form-control pl-10"
                placeholder="{{ $lihatIdentitas ? 'Cari judul, isi, nama, atau NIM...' : 'Cari judul atau isi aspirasi...' }}">
        </div>

        @foreach ([['name' => 'jenis', 'label' => 'Jenis', 'icon' => 'chat', 'semua' => 'Semua Jenis', 'options' => config('himatif.jenis_aspirasi')], ['name' => 'status', 'label' => 'Status', 'icon' => 'check-circle', 'semua' => 'Semua Status', 'options' => StatusAspirasi::options()], ['name' => 'departemen', 'label' => 'Disposisi', 'icon' => 'squares', 'semua' => 'Semua Departemen', 'options' => $departemens]] as $select)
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
                <a href="{{ route('admin.aspirasi.index') }}"
                    class="inline-flex items-center rounded-xl px-3 text-sm font-semibold text-stone-500 hover:text-brand-800">Reset</a>
            @endif
        </div>
    </form>

    {{-- Daftar --}}
    <section class="rounded-2xl border border-stone-200 bg-white shadow-sm">
        <header class="flex flex-wrap items-center justify-between gap-2 px-5 py-4 sm:px-6">
            <h2 class="flex items-center gap-2.5 text-lg font-bold text-brand-800">
                <x-ui.icon name="menu" class="size-6" /> Daftar Aspirasi
            </h2>
            @if ($aspirasis->total())
                <p class="text-sm text-stone-500">{{ $aspirasis->total() }} aspirasi</p>
            @endif
        </header>

        @if ($aspirasis->isEmpty())
            <div class="px-5 pb-6">
                @if ($adaFilter)
                    <x-ui.empty-state icon="search" title="Tidak ada yang cocok"
                        message="Coba kata kunci atau filter lain." />
                @else
                    <x-ui.empty-state icon="chat" title="Belum ada aspirasi"
                        message="Aspirasi yang dikirim mahasiswa dari halaman Aspirasi akan muncul di sini." />
                @endif
            </div>
        @else
            <div class="overflow-x-auto rounded-b-2xl xl:overflow-visible">
                <table class="w-full min-w-245 text-left text-sm">
                    <thead class="bg-brand-100 text-xs tracking-wide text-stone-900 uppercase">
                        <tr>
                            <th class="px-5 py-3.5 font-bold">No.</th>
                            <th class="px-5 py-3.5 font-bold">Aspirasi</th>
                            <th class="px-5 py-3.5 font-bold">Jenis</th>
                            <th class="px-5 py-3.5 font-bold">Pengirim</th>
                            <th class="px-5 py-3.5 font-bold">Disposisi</th>
                            <th class="px-5 py-3.5 font-bold">Tanggal</th>
                            <th class="px-5 py-3.5 text-center font-bold">Status</th>
                            <th class="px-5 py-3.5 text-center font-bold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($aspirasis as $aspirasi)
                            <tr @class([
                                'hover:bg-stone-50/60',
                                'bg-amber-50/40' => $aspirasi->status === StatusAspirasi::Baru,
                            ])>
                                <td class="px-5 py-3.5 text-stone-500">
                                    {{ str_pad($aspirasis->firstItem() + $loop->index, 2, '0', STR_PAD_LEFT) }}</td>
                                <td class="max-w-xs px-5 py-3.5">
                                    <a href="{{ route('admin.aspirasi.show', $aspirasi) }}"
                                        class="font-semibold text-stone-900 hover:text-brand-800 hover:underline">{{ $aspirasi->judul }}</a>
                                    <p class="line-clamp-1 text-xs text-stone-500">{{ $aspirasi->isi }}</p>
                                </td>
                                <td class="px-5 py-3.5 text-stone-700">{{ $aspirasi->jenis }}</td>
                                <td class="px-5 py-3.5">
                                    @if ($lihatIdentitas)
                                        <span class="block font-medium text-stone-900">{{ $aspirasi->nama }}</span>
                                        <span
                                            class="block text-xs text-stone-500 tabular-nums">{{ $aspirasi->nim }}{{ $aspirasi->kelas ? ' · ' . $aspirasi->kelas : '' }}</span>
                                    @else
                                        <span
                                            class="inline-flex items-center gap-1.5 text-xs text-stone-500 italic"><x-ui.icon
                                                name="lock-closed" class="size-3.5" /> Dirahasiakan</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-stone-700">{{ $aspirasi->departemen?->nama ?? '–' }}</td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span
                                        class="block text-stone-800">{{ $aspirasi->created_at->translatedFormat('d M Y') }}</span>
                                    <span
                                        class="block text-xs text-stone-500">{{ $aspirasi->created_at->format('H.i') }}</span>
                                </td>
                                <td class="px-5 py-3.5 text-center"><x-ui.badge dot
                                        :variant="$aspirasi->status->badge()">{{ $aspirasi->status->label() }}</x-ui.badge></td>
                                <td class="px-5 py-3.5 text-center">
                                    <x-admin.action-menu>
                                        <x-admin.action-menu.item :href="route('admin.aspirasi.show', $aspirasi)" icon="chat">Lihat &amp;
                                            Tanggapi</x-admin.action-menu.item>
                                        <x-admin.action-menu.item delete :href="route('admin.aspirasi.destroy', $aspirasi)" icon="trash"
                                            :confirm="'Hapus aspirasi: ' .
                                                $aspirasi->judul .
                                                '? Pengirim tidak akan bisa melihatnya lagi.'">Hapus</x-admin.action-menu.item>
                                    </x-admin.action-menu>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <x-ui.pagination :paginator="$aspirasis" />
</x-layouts.admin>
