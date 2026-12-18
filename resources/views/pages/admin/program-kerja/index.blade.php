@php
    use App\Enums\StatusProgramKerja;
    use App\Enums\VisibilitasProgramKerja;

    $adaFilter = collect($filter)->except('periode')->filter()->isNotEmpty();

    $selects = [
        [
            'name' => 'visibilitas',
            'label' => 'Visibilitas',
            'semua' => 'Semua',
            'options' => VisibilitasProgramKerja::options(),
        ],
        [
            'name' => 'status',
            'label' => 'Status',
            'semua' => 'Semua Status',
            'options' => StatusProgramKerja::options(),
        ],
        [
            'name' => 'departemen',
            'label' => 'Departemen',
            'semua' => 'Semua Departemen',
            'options' => $departemens->pluck('kode', 'id')->all(),
        ],
    ];

    if ($periodes->count() > 1) {
        $selects[] = [
            'name' => 'periode',
            'label' => 'Periode',
            'semua' => null,
            'options' => $periodes->pluck('nama', 'id')->all(),
        ];
    }
@endphp

<x-layouts.admin title="Program Kerja">
    <x-admin.page-header title="Program Kerja"
        subtitle="Terlihat seluruh BPH. Hanya yang berstatus Terbit yang tampil di website.">
        @if ($bisaBuat)
            <x-ui.button :href="route('admin.program-kerja.create')" icon="plus">Tambah Program Kerja</x-ui.button>
        @endif
    </x-admin.page-header>

    <form method="GET"
        class="mb-6 flex flex-wrap items-end gap-3 rounded-2xl border border-stone-200 bg-white p-4 shadow-sm">
        <div class="relative min-w-60 flex-1">
            <label for="q" class="sr-only">Cari</label>
            <x-ui.icon name="search"
                class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-brand-700" />
            <input type="search" id="q" name="q" value="{{ $filter['q'] ?? '' }}"
                class="form-control pl-10" placeholder="Cari nama program kerja...">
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
                            <option value="{{ $value }}" @selected((string) ($filter[$select['name']] ?? '') === (string) $value)>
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
                <x-ui.button :href="route('admin.program-kerja.index')" variant="outline">Reset</x-ui.button>
            @endif
        </div>
    </form>

    @if ($prokers->isEmpty())
        <x-ui.empty-state icon="squares" title="Belum ada program kerja" :message="$adaFilter
            ? 'Tidak ada program kerja yang cocok dengan filter.'
            : 'Program kerja yang ditambahkan akan tampil di sini.'" />
    @else
        <div class="overflow-x-auto rounded-2xl border border-stone-200">
            <table class="w-full min-w-200 text-left text-sm">
                <thead class="bg-stone-50 text-xs font-bold tracking-wide text-stone-500 uppercase">
                    <tr>
                        <th class="px-5 py-3">Program Kerja</th>
                        <th class="px-5 py-3">Ketua Pelaksana</th>
                        <th class="px-5 py-3">Tanggal</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Visibilitas</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach ($prokers as $pk)
                        @php
                            $status = $pk->status();
                        @endphp
                        <tr class="hover:bg-stone-50/60">
                            <td class="px-5 py-4">
                                <a href="{{ route('admin.program-kerja.show', $pk) }}"
                                    class="font-bold text-stone-900 hover:text-brand-800">{{ $pk->nama }}</a>
                                <div class="mt-1 flex flex-wrap items-center gap-2">
                                    <x-ui.badge variant="solid">{{ $pk->departemen?->kode ?? 'HIMATIF' }}</x-ui.badge>
                                    @if ($pk->kategori)
                                        <span class="text-xs text-stone-500">{{ $pk->kategori }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-4 text-stone-600">
                                {{ $pk->ketuaPelaksana?->mahasiswa?->nama ?? '-' }}</td>
                            <td class="px-5 py-4 whitespace-nowrap text-stone-700">{{ $pk->tanggalLabel() }}</td>
                            <td class="px-5 py-4">
                                <x-ui.badge :variant="$status->badge()" dot>{{ $status->label() }}</x-ui.badge>
                            </td>
                            <td class="px-5 py-4">
                                <x-ui.badge :variant="$pk->visibilitas->badge()">{{ $pk->visibilitas->label() }}</x-ui.badge>
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <x-ui.button :href="route('admin.program-kerja.show', $pk)" variant="outline" size="sm">Detail</x-ui.button>
                                @can('update', $pk)
                                    <x-ui.button :href="route('admin.program-kerja.edit', $pk)" variant="outline" size="sm">Edit</x-ui.button>
                                @endcan
                                @can('delete', $pk)
                                    <x-admin.delete-button :action="route('admin.program-kerja.destroy', $pk)" :confirm="'Hapus program kerja ' . $pk->nama . '?'" />
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <x-ui.pagination :paginator="$prokers" />
    @endif
</x-layouts.admin>
