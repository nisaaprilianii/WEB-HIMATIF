@php($baru = !$departemen->exists)

<x-layouts.admin :title="$baru ? 'Tambah Departemen' : 'Edit ' . $departemen->kode">
    <x-admin.page-header :title="$baru ? 'Tambah Departemen' : 'Edit Departemen ' . $departemen->kode" :back="route('admin.departemen.index')" />

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        <x-admin.card title="Data Departemen">
            <form method="POST" enctype="multipart/form-data" class="space-y-5"
                action="{{ $baru ? route('admin.departemen.store') : route('admin.departemen.update', $departemen) }}">
                @csrf
                @unless ($baru)
                    @method('PUT')
                @endunless

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-[1fr_7rem]">
                    <x-form.input name="kode" label="Kode" placeholder="KOMINFO" :value="$departemen->kode" required
                        class="uppercase" />
                    <x-form.input type="number" name="urutan" label="Urutan" min="0" :value="$departemen->urutan"
                        required />
                </div>
                <x-form.input name="nama" label="Nama lengkap" placeholder="Komunikasi dan Informasi"
                    :value="$departemen->nama" required />
                <x-form.textarea name="deskripsi" label="Deskripsi" rows="3" :value="$departemen->deskripsi" />
                <x-form.image name="logo" label="Logo (opsional)" :current="$departemen->logo ? $departemen->logoUrl() : null"
                    hint="Kosongkan untuk memakai logo HIMATIF. Maks 1 MB." />

                <x-ui.button type="submit"
                    class="w-full">{{ $baru ? 'Simpan Departemen' : 'Simpan Perubahan' }}</x-ui.button>
            </form>
        </x-admin.card>

        @unless ($baru)
            <x-admin.card title="Divisi" subtitle="Divisi di bawah departemen ini. Boleh kosong.">
                <div class="space-y-3">
                    @forelse ($departemen->divisis as $divisi)
                        <div class="flex items-start gap-2">
                            <form method="POST"
                                action="{{ route('admin.departemen.divisi.update', [$departemen, $divisi]) }}"
                                class="flex flex-1 gap-2">
                                @csrf @method('PUT')
                                <input type="number" name="urutan" value="{{ $divisi->urutan }}" min="0"
                                    aria-label="Urutan" class="form-control w-20">
                                <input type="text" name="nama" value="{{ $divisi->nama }}" required
                                    aria-label="Nama divisi" class="form-control">
                                <x-ui.button type="submit" variant="outline" size="sm">Simpan</x-ui.button>
                            </form>
                            <x-admin.delete-button :action="route('admin.departemen.divisi.destroy', [$departemen, $divisi])" :confirm="'Hapus ' . $divisi->nama . '?'" class="mt-1" />
                        </div>
                    @empty
                        <p class="rounded-xl bg-stone-50 p-4 text-sm text-stone-500">Belum ada divisi.</p>
                    @endforelse
                </div>

                <form method="POST" action="{{ route('admin.departemen.divisi.store', $departemen) }}"
                    class="mt-6 flex gap-2 border-t border-stone-100 pt-6">
                    @csrf
                    <label for="divisi-baru" class="sr-only">Nama divisi baru</label>
                    <input type="text" id="divisi-baru" name="nama"
                        placeholder="Nama divisi baru, mis. Divisi Kaderisasi" required class="form-control">
                    <x-ui.button type="submit" icon="plus" class="shrink-0">Tambah</x-ui.button>
                </form>
            </x-admin.card>
        @endunless
    </div>
</x-layouts.admin>
