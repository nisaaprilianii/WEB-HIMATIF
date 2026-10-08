{{--
    Satu kotak pengurus di struktur manual (form Sejarah): nama + foto.
    - Baris tersimpan / slot tetap: `kunci` = string biasa.
    - Baris baru dari tombol "Tambah Staff": `dinamis` = true dan `kunci` = ekspresi Alpine (mis. "k").
    - `hapus` = boleh dihapus (Staff). Kotak yang dihapus disembunyikan dan input-nya di-disable,
      sehingga tidak ikut terkirim → server menghapus barisnya.
--}}
@props([
    'kunci',
    'jabatan',
    'label',
    'departemen' => null,
    'divisi' => null,
    'orang' => null,
    'dinamis' => false,
    'hapus' => false,
])

@php
    // Nama input: statis untuk baris dari server, x-bind:name untuk baris buatan Alpine.
    $nama = fn(string $field) => $dinamis
        ? 'x-bind:name="\'struktur[\' + ' . $kunci . ' + \'][' . $field . ']\'"'
        : 'name="struktur[' . $kunci . '][' . $field . ']"';
    $lama = fn(string $field, $bawaan = null) => $dinamis ? $bawaan : old("struktur.{$kunci}.{$field}", $bawaan);
@endphp

<div x-data="{ dihapus: false, url: @js($orang?->fotoUrl()) }" x-show="! dihapus"
    {{ $attributes->class('rounded-xl border border-stone-200 bg-white p-3') }}>
    <div class="mb-2 flex items-center justify-between gap-2">
        <p class="text-xs font-bold text-brand-800">{{ $label }}</p>
        @if ($hapus)
            <button type="button" x-on:click="dihapus = true" class="text-stone-400 hover:text-red-600" aria-label="Hapus">
                <x-ui.icon name="x" class="size-4" />
            </button>
        @endif
    </div>

    @if ($orang)
        <input type="hidden" {!! $nama('id') !!} value="{{ $orang->id }}" x-bind:disabled="dihapus">
    @endif
    <input type="hidden" {!! $nama('jabatan') !!} value="{{ $jabatan->value }}" x-bind:disabled="dihapus">
    <input type="hidden" {!! $nama('departemen_id') !!} value="{{ $departemen }}" x-bind:disabled="dihapus">
    <input type="hidden" {!! $nama('divisi_id') !!} value="{{ $divisi }}" x-bind:disabled="dihapus">

    <input type="text" {!! $nama('nama') !!} value="{{ $lama('nama', $orang?->nama) }}" placeholder="Nama lengkap"
        maxlength="255" x-bind:disabled="dihapus" class="form-control mb-2 px-3 py-2">

    <label
        class="flex h-20 cursor-pointer items-center justify-center gap-3 overflow-hidden rounded-lg border border-dashed border-stone-300 bg-stone-50 text-center hover:bg-brand-50">
        <img x-show="url" x-bind:src="url" alt="" class="h-full w-16 object-cover"
            @unless ($orang?->foto) x-cloak @endunless>
        <span class="text-xs">
            <span class="flex items-center justify-center gap-1 font-semibold text-brand-800"><x-ui.icon name="upload"
                    class="size-4" /> <span x-text="url ? 'Ganti Foto' : 'Pilih Foto'">Pilih Foto</span></span>
            <span class="text-[10px] text-stone-500">JPG, PNG (Maks. 2 MB)</span>
        </span>
        <input type="file" {!! $nama('foto') !!} accept="image/jpeg,image/png,image/webp" class="sr-only"
            x-bind:disabled="dihapus"
            x-on:change="url = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : url">
    </label>

    @if ($orang?->foto)
        <label class="mt-1.5 flex items-center gap-1.5 text-[11px] text-stone-600">
            <input type="checkbox" {!! $nama('hapus_foto') !!} value="1" class="accent-brand-800"
                x-bind:disabled="dihapus"> Hapus foto
        </label>
    @endif

    @unless ($dinamis)
        @error("struktur.{$kunci}.nama")
            <p class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
        @enderror
        @error("struktur.{$kunci}.foto")
            <p class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
        @enderror
    @endunless
</div>
