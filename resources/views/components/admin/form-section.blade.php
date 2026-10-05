{{-- Judul bagian form bergaris kiri (Data Mahasiswa, Data Akun, ...). --}}
@props(['title', 'subtitle' => null])

<div {{ $attributes->class('mb-5 rounded-lg border-l-4 border-brand-800 bg-brand-50 px-4 py-3') }}>
    <h2 class="font-bold text-brand-800">{{ $title }}</h2>
    @if ($subtitle)
        <p class="mt-0.5 text-xs text-stone-600">{{ $subtitle }}</p>
    @endif
</div>
