@php
    use App\Enums\JenisRapat;
    use App\Enums\StatusRapat;

    $adaFilter = collect($filter)->except('periode')->filter()->isNotEmpty();

    $selects = [
        ['name' => 'jenis', 'label' => 'Jenis', 'semua' => 'Semua Jenis', 'options' => JenisRapat::options()],
        ['name' => 'status', 'label' => 'Status', 'semua' => 'Semua Status', 'options' => StatusRapat::options()],
        ['name' => 'waktu', 'label' => 'Waktu', 'semua' => 'Semua Waktu', 'options' => ['mendatang' => 'Mendatang', 'lalu' => 'Sudah Lewat']],
    ];

    if ($periodes->count() > 1) {
        $selects[] = ['name' => 'periode', 'label' => 'Periode', 'semua' => null, 'options' => $periodes->pluck('nama', 'id')->all()];
    }
@endphp

<x-layouts.admin title="Rapat">
    <x-admin.page-header title="Rapat"
        subtitle="Jadwal rapat pengurus HIMATIF. Rapat bersifat internal dan tidak tampil di website publik.">
        @if ($bisaKelola)
            <x-ui.button :href="route('admin.rapat.create')" icon="plus">Jadwalkan Rapat</x-ui.button>
        @endif
    </x-admin.page-header>

    <form method="GET"
        class="mb-6 flex flex-wrap items-end gap-3 rounded-2xl border border-stone-200 bg-white p-4 shadow-sm">
        <div class="relative min-w-60 flex-1">
            <label for="q" class="sr-only">Cari</label>
            <x-ui.icon name="search"
                class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-brand-700" />
            <input type="search" id="q" name="q" value="{{ $filter['q'] ?? '' }}" class="form-control pl-10"
                placeholder="Cari judul rapat...">
        </div>

        @foreach ($selects as $select)
            <div class="w-44">
                <label for="{{ $select['name'] }}"
                    class="mb-1 block text-xs font-semibold text-stone-600">{{ $select['label'] }}</label>
                <div class="relative">
                    <select id="{{ $select['name'] }}" name="{{ $select['name'] }}"
                        class="form-control appearance-none pr-9">
                        @if ($select['semua'])
                            <option value="">{{ $select['semua'] }}</option>
                        @endif
                        @foreach ($select['options'] as $value => $label)
                            <option value="{{ $value }}" @selected((string) ($filter[$select['name']] ?? ($select['name'] === 'periode' ? $periode?->id : '')) === (string) $value)>
                                {{ $label }}</option>
                        @endforeach
                    </select>
                    <x-ui.icon name="chevron-down"
                        class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-stone-500" />
                </div>
            </div>
        @endforeach

        <div class="flex gap-2">
            <x-ui.button type="submit">Terapkan</x-ui.button>
            @if ($adaFilter)
                <x-ui.button :href="route('admin.rapat.index')" variant="outline">Reset</x-ui.button>
            @endif
        </div>
    </form>

    @if ($rapats->isEmpty())
        <x-ui.empty-state icon="clock" title="Belum ada rapat"
            :message="$adaFilter ? 'Tidak ada rapat yang cocok dengan filter.' : 'Rapat yang dijadwalkan akan tampil di sini.'" />
    @else
        <div class="overflow-x-auto rounded-2xl border border-stone-200">
            <table class="w-full min-w-180 text-left text-sm">
                <thead class="bg-stone-50 text-xs font-bold tracking-wide text-stone-500 uppercase">
                    <tr>
                        <th class="px-5 py-3">Rapat</th>
                        <th class="px-5 py-3">Waktu</th>
                        <th class="px-5 py-3">Tempat</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach ($rapats as $rapat)
                        <tr class="hover:bg-stone-50/60">
                            <td class="px-5 py-4">
                                <a href="{{ route('admin.rapat.show', $rapat) }}"
                                    class="font-bold text-stone-900 hover:text-brand-800">{{ $rapat->judul }}</a>
                                <div class="mt-1 flex flex-wrap items-center gap-2">
                                    <x-ui.badge :variant="$rapat->jenis->badge()">{{ $rapat->jenis->label() }}</x-ui.badge>
                                    <span class="text-xs text-stone-500">{{ $rapat->sasaranLabel() }}</span>
                                </div>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <p class="font-semibold text-stone-900">
                                    {{ $rapat->tanggal->locale('id')->translatedFormat('D, d M Y') }}</p>
                                <p class="text-xs text-stone-500">{{ $rapat->waktuLabel() }}</p>
                            </td>
                            <td class="px-5 py-4 text-stone-600">{{ $rapat->lokasi ?: ($rapat->tautan_online ? 'Online' : '-') }}</td>
                            <td class="px-5 py-4">
                                <x-ui.badge :variant="$rapat->status->badge()" dot>{{ $rapat->status->label() }}</x-ui.badge>
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <x-ui.button :href="route('admin.rapat.show', $rapat)" variant="outline" size="sm">Detail</x-ui.button>
                                @can('update', $rapat)
                                    <x-ui.button :href="route('admin.rapat.edit', $rapat)" variant="outline" size="sm">Edit</x-ui.button>
                                    <x-admin.delete-button :action="route('admin.rapat.destroy', $rapat)" :confirm="'Hapus rapat ' . $rapat->judul . '?'" />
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