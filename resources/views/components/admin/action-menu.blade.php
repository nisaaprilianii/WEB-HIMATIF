{{--
    Menu aksi ⋮ per baris tabel. Memakai <details> bawaan HTML, jadi tetap bisa
    dibuka walau JavaScript belum termuat; Alpine hanya menutupnya saat klik di luar.

    <x-admin.action-menu>
        <x-admin.action-menu.item :href="..." icon="eye">Lihat Detail</x-admin.action-menu.item>
    </x-admin.action-menu>
--}}
<details x-data x-on:click.outside="$el.removeAttribute('open')" class="relative inline-block text-left">
    <summary
        class="flex size-8 cursor-pointer list-none items-center justify-center rounded-lg text-stone-500 transition-colors hover:bg-stone-100 hover:text-stone-900 [&::-webkit-details-marker]:hidden"
        aria-label="Aksi">
        <x-ui.icon name="ellipsis-vertical" class="size-5" />
    </summary>
    <div class="absolute right-0 z-20 mt-1 w-44 rounded-xl border border-stone-100 bg-white py-1.5 text-sm shadow-xl">
        {{ $slot }}
    </div>
</details>
