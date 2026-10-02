{{-- Kotak konten admin (form, tabel). --}}
@props(['title' => null, 'subtitle' => null])

<section {{ $attributes->class('rounded-2xl border border-stone-200 bg-white') }}>
    @if ($title)
        <header class="border-b border-stone-100 px-5 py-4 sm:px-6">
            <h2 class="text-base font-bold text-stone-900">{{ $title }}</h2>
            @if ($subtitle)
                <p class="mt-0.5 text-sm text-stone-500">{{ $subtitle }}</p>
            @endif
        </header>
    @endif
    <div class="p-5 sm:p-6">{{ $slot }}</div>
</section>
