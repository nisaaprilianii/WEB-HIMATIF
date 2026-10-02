@php
    use App\Enums\StatusMahasiswa;
    $adaFilter = array_filter($filter) !== [];
@endphp

<x-layouts.admin title="Data Mahasiswa">
    <x-admin.page-header title="Data Mahasiswa"
        subtitle="Data induk mahasiswa Teknik Informatika. Dipakai untuk mencocokkan pendaftaran akun dan data BPH.">
        <x-ui.button :href="route('admin.mahasiswa.impor')" variant="outline" icon="upload">Impor</x-ui.button>
        <x-ui.button :href="route('admin.mahasiswa.ekspor', $filter)" variant="outline" icon="download">Ekspor</x-ui.button>
        <x-ui.button :href="route('admin.mahasiswa.create')" icon="plus">Tambah</x-ui.button>
    </x-admin.page-header>

    {{-- Ringkasan per status --}}
    <div class="mb-6 flex flex-wrap gap-2 text-sm">
        @foreach (StatusMahasiswa::cases() as $status)
            <a href="{{ route('admin.mahasiswa.index', array_merge($filter, ['status' => $status->value])) }}"
                @class([
                    'rounded-xl border px-4 py-2 transition-colors',
                    'border-brand-800 bg-brand-50' =>
                        ($filter['status'] ?? null) === $status->value,
                    'border-stone-200 hover:border-stone-300' =>
                        ($filter['status'] ?? null) !== $status->value,
                ])>
                <span class="text-stone-500">{{ $status->label() }}</span>
                <strong
                    class="ml-1.5 text-stone-900">{{ number_format($ringkasan[$status->value] ?? 0, 0, ',', '.') }}</strong>
            </a>
        @endforeach
    </div>

    {{-- Filter --}}
    <form method="GET" class="mb-6 grid grid-cols-1 gap-3 sm:grid-cols-[1fr_10rem_10rem_auto]">
        <div class="relative">
            <x-ui.icon name="search"
                class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-stone-400" />
            <label for="q" class="sr-only">Cari</label>
            <input type="search" id="q" name="q" value="{{ $filter['q'] ?? '' }}"
                placeholder="Cari NIM atau nama..." class="form-control pl-10">
        </div>
        <label for="angkatan" class="sr-only">Angkatan</label>
        <select id="angkatan" name="angkatan" class="form-control" onchange="this.form.submit()">
            <option value="">Semua angkatan</option>
            @foreach ($angkatans as $angkatan)
                <option value="{{ $angkatan }}" @selected((string) ($filter['angkatan'] ?? '') === (string) $angkatan)>{{ $angkatan }}</option>
            @endforeach
        </select>
        <label for="status" class="sr-only">Status</label>
        <select id="status" name="status" class="form-control" onchange="this.form.submit()">
            <option value="">Semua status</option>
            @foreach (StatusMahasiswa::options() as $value => $label)
                <option value="{{ $value }}" @selected(($filter['status'] ?? '') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <div class="flex gap-2">
            <x-ui.button type="submit" variant="outline">Cari</x-ui.button>
            @if ($adaFilter)
                <x-ui.button :href="route('admin.mahasiswa.index')" variant="light" class="border border-stone-200">Reset</x-ui.button>
            @endif
        </div>
    </form>

    @if ($mahasiswas->isEmpty())
        @if ($adaFilter)
            <x-ui.empty-state icon="search" title="Tidak ada yang cocok" message="Coba kata kunci atau filter lain." />
        @else
            <x-ui.empty-state icon="user-group" title="Belum ada data mahasiswa"
                message="Impor daftar mahasiswa dari Excel, atau tambahkan satu per satu.">
                <x-ui.button :href="route('admin.mahasiswa.impor')" icon="upload">Impor dari Excel</x-ui.button>
            </x-ui.empty-state>
        @endif
    @else
        <p class="mb-3 text-sm text-stone-500">
            Menampilkan {{ $mahasiswas->firstItem() }}–{{ $mahasiswas->lastItem() }} dari <strong
                class="text-stone-900">{{ number_format($mahasiswas->total(), 0, ',', '.') }}</strong> mahasiswa
        </p>

        <div class="overflow-x-auto rounded-2xl border border-stone-200">
            <table class="w-full min-w-190 text-left text-sm">
                <thead class="bg-stone-50 text-xs font-bold tracking-wide text-stone-500 uppercase">
                    <tr>
                        <th class="px-5 py-3">NIM</th>
                        <th class="px-5 py-3">Nama</th>
                        <th class="px-5 py-3">Angkatan / Kelas</th>
                        <th class="px-5 py-3">Kontak</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach ($mahasiswas as $mahasiswa)
                        <tr class="hover:bg-stone-50/60">
                            <td class="px-5 py-3.5 font-mono text-xs text-stone-700">{{ $mahasiswa->nim }}</td>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-stone-900">{{ $mahasiswa->nama }}</p>
                                @if ($mahasiswa->user)
                                    <p class="text-xs text-emerald-700">Punya akun</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-stone-600">{{ $mahasiswa->angkatan }} ·
                                {{ $mahasiswa->kelas ?? '–' }}</td>
                            <td class="px-5 py-3.5 text-xs text-stone-600">
                                <p>{{ $mahasiswa->email ?? '–' }}</p>
                                <p>{{ $mahasiswa->whatsapp ?? '' }}</p>
                            </td>
                            <td class="px-5 py-3.5"><x-ui.badge
                                    :variant="$mahasiswa->status->badge()">{{ $mahasiswa->status->label() }}</x-ui.badge></td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <x-ui.button :href="route('admin.mahasiswa.edit', $mahasiswa)" variant="outline" size="sm">Edit</x-ui.button>
                                @unless ($mahasiswa->user)
                                    <x-admin.delete-button :action="route('admin.mahasiswa.destroy', $mahasiswa)" :confirm="'Hapus ' . $mahasiswa->nama . ' (' . $mahasiswa->nim . ')?'" />
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <x-ui.pagination :paginator="$mahasiswas" />
    @endif
</x-layouts.admin>
