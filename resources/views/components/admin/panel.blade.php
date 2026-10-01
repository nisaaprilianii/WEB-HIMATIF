{{-- Panel berjudul di dashboard (Perlu Perhatian, Kegiatan Terdekat, ...). --}}
@props(['title', 'icon', 'href' => null])

<section {{ $attributes->class('rounded-2xl border border-stone-200 p-5 sm:p-6') }}>
    <div class="mb-5 flex items-center justify-between gap-3">
        <h2 class="flex items-center gap-2.5 text-lg font-bold text-stone-900">
            <x-ui.icon :name="$icon" class="size-5 text-brand-500" /> {{ $title }}
        </h2>
        @if ($href)
            <x-ui.link-arrow :href="$href" class="text-xs">Lihat Semua</x-ui.link-arrow>
        @endif
    </div>
    {{ $slot }}
</section>
