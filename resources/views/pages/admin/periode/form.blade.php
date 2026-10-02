@php($baru = !$periode->exists)

<x-layouts.admin :title="$baru ? 'Tambah Periode' : 'Edit Periode ' . $periode->nama">
    <x-admin.page-header :title="$baru ? 'Tambah Periode' : 'Edit Periode ' . $periode->nama" :back="route('admin.periode.index')" />

    <form method="POST" enctype="multipart/form-data"
        action="{{ $baru ? route('admin.periode.store') : route('admin.periode.update', $periode) }}"
        class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        @csrf
        @unless ($baru)
            @method('PUT')
        @endunless

        <div class="space-y-6 xl:col-span-2">
            <x-admin.card title="Sejarah Periode" subtitle="Tampil di bagian Perjalanan HIMATIF pada halaman Sejarah.">
                <x-form.textarea name="sejarah" label="Kilas balik" rows="6" :value="$periode->sejarah"
                    placeholder="Ceritakan langkah, capaian, atau semangat kepengurusan periode ini." />
            </x-admin.card>

            <x-admin.card title="Visi & Misi">
                <div class="space-y-5">
                    <x-form.textarea name="visi" label="Visi" rows="4" :value="$periode->visi" />
                    <x-form.textarea name="misi_teks" label="Misi" rows="8"
                        hint="Satu poin misi per baris. Nomor urut dibuat otomatis." :value="implode(PHP_EOL, $periode->misi ?? [])" />
                    @error('misi.*')
                        <p class="text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </x-admin.card>
        </div>

        <div class="space-y-6">
            <x-admin.card title="Data Periode">
                <div class="space-y-5">
                    <x-form.input name="nama" label="Nama periode" placeholder="2025 - 2026" :value="$periode->nama"
                        required hint='Format: "2025 - 2026".' />
                    <x-form.input type="date" name="tanggal_mulai" label="Tanggal mulai" :value="$periode->tanggal_mulai?->format('Y-m-d')"
                        required />
                    <x-form.input type="date" name="tanggal_selesai" label="Tanggal selesai" :value="$periode->tanggal_selesai?->format('Y-m-d')"
                        required />
                    <x-form.image name="banner" label="Banner (opsional)" :current="$periode->bannerUrl()"
                        hint="Latar kartu periode. JPG/PNG/WEBP, maks 2 MB, rasio lebar ±5:1." />
                </div>
            </x-admin.card>

            <x-ui.button type="submit" size="lg"
                class="w-full">{{ $baru ? 'Simpan Periode' : 'Simpan Perubahan' }}</x-ui.button>
        </div>
    </form>
</x-layouts.admin>s
