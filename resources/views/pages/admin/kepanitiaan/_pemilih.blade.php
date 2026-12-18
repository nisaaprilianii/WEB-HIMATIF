{{-- Param: $m = ekspresi Alpine objek orang; $np / $nn = ekspresi JS nama input pengurus_id / nama. --}}
<div class="relative min-w-56 flex-1" x-on:click.outside="{{ $m }}.buka = false">
    <input type="hidden" :name="{!! $np !!}" :value="{{ $m }}.pengurus_id">
    <input type="hidden" :name="{!! $nn !!}" :value="{{ $m }}.nama">

    {{-- Sudah dipilih dari BPH --}}
    <div x-show="{{ $m }}.pengurus_id"
        class="flex items-center justify-between gap-2 rounded-xl border border-stone-300 bg-stone-50 px-3.5 py-2.5 text-sm">
        <span class="font-semibold text-stone-900" x-text="{{ $m }}.nama"></span>
        <button type="button" x-on:click="ganti({{ $m }})" class="text-xs font-semibold text-brand-800 hover:underline">Ganti</button>
    </div>

    {{-- Ketik manual --}}
    <div x-show="! {{ $m }}.pengurus_id && {{ $m }}.manual" class="flex items-center gap-2">
        <input type="text" x-model="{{ $m }}.nama" maxlength="100" class="form-control" placeholder="Ketik nama lengkap">
        <button type="button" x-on:click="ganti({{ $m }})" class="shrink-0 text-xs font-semibold text-brand-800 hover:underline">Cari BPH</button>
    </div>

    {{-- Cari dari BPH --}}
    <div x-show="! {{ $m }}.pengurus_id && ! {{ $m }}.manual">
        <input type="text" x-model="{{ $m }}.q" x-on:input.debounce.300ms="cari({{ $m }})"
            x-on:focus="{{ $m }}.buka = true" class="form-control" placeholder="Cari nama / NIM BPH...">
        <div x-show="{{ $m }}.buka" x-cloak
            class="absolute z-20 mt-1 w-full overflow-hidden rounded-xl border border-stone-200 bg-white shadow-lg">
            <template x-for="p in {{ $m }}.hasil" :key="p.id">
                <button type="button" x-on:click="pilih({{ $m }}, p)" class="block w-full px-3.5 py-2 text-left text-sm hover:bg-stone-50">
                    <span class="font-semibold text-stone-900" x-text="p.nama"></span>
                    <span class="block text-xs text-stone-500" x-text="p.info"></span>
                </button>
            </template>
            <p x-show="{{ $m }}.q.trim().length < 2" class="px-3.5 py-2 text-xs text-stone-500">Ketik minimal 2 huruf.</p>
            <p x-show="{{ $m }}.q.trim().length >= 2 && {{ $m }}.hasil.length === 0" class="px-3.5 py-2 text-xs text-stone-500">Tidak ditemukan di data BPH.</p>
            <button type="button" x-on:click="lainnya({{ $m }})"
                class="block w-full border-t border-stone-100 px-3.5 py-2 text-left text-sm font-semibold text-brand-800 hover:bg-brand-50">
                Lainnya (ketik manual)
            </button>
        </div>
    </div>
</div>