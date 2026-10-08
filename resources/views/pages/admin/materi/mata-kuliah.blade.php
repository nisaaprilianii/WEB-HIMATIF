<x-layouts.admin title="Mata Kuliah">
    <x-admin.page-header title="Mata Kuliah"
        subtitle="Daftar mata kuliah untuk mengelompokkan materi. Semester materi mengikuti mata kuliahnya."
        :back="route('admin.materi.index')" />

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[1fr_22rem]">
        <x-admin.card title="Daftar Mata Kuliah">
            <div class="space-y-3">
                @forelse ($mataKuliahs as $mk)
                    <div class="flex items-start gap-2">
                        <form method="POST" action="{{ route('admin.mata-kuliah.update', $mk) }}"
                            class="flex flex-1 flex-wrap gap-2 sm:flex-nowrap">
                            @csrf @method('PUT')
                            <input type="text" name="nama" value="{{ $mk->nama }}" required maxlength="100"
                                aria-label="Nama mata kuliah" class="form-control">
                            <select name="semester" aria-label="Semester" class="form-control w-36 shrink-0">
                                @foreach (range(1, 8) as $s)
                                    <option value="{{ $s }}" @selected($mk->semester === $s)>Semester
                                        {{ $s }}</option>
                                @endforeach
                            </select>
                            <x-ui.button type="submit" variant="outline" size="sm"
                                class="shrink-0">Simpan</x-ui.button>
                        </form>
                        @if ($mk->materis_count)
                            <span class="mt-2 shrink-0 text-xs text-stone-500"
                                title="Tidak bisa dihapus selama masih punya materi">{{ $mk->materis_count }}
                                materi</span>
                        @else
                            <x-admin.delete-button :action="route('admin.mata-kuliah.destroy', $mk)" :confirm="'Hapus ' . $mk->nama . '?'" class="mt-1" />
                        @endif
                    </div>
                @empty
                    <p class="rounded-xl bg-stone-50 p-4 text-sm text-stone-500">Belum ada mata kuliah. Tambahkan lewat
                        form di samping.</p>
                @endforelse
            </div>
        </x-admin.card>

        <x-admin.card title="Tambah Mata Kuliah">
            <form method="POST" action="{{ route('admin.mata-kuliah.store') }}" class="space-y-4">
                @csrf
                <x-form.input name="nama" label="Nama mata kuliah" placeholder="Struktur Data" required
                    maxlength="100" />
                <x-form.select name="semester" label="Semester" placeholder="Pilih semester" required
                    :options="collect(range(1, 8))->mapWithKeys(fn($s) => [$s => 'Semester ' . $s])->all()" />
                <x-ui.button type="submit" icon="plus" class="w-full">Tambah</x-ui.button>
            </form>
        </x-admin.card>
    </div>
</x-layouts.admin>
