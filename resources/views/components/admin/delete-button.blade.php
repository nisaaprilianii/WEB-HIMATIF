{{-- Tombol hapus dengan konfirmasi browser. --}}
@props(['action', 'confirm' => 'Yakin ingin menghapus data ini?', 'label' => 'Hapus'])

<form method="POST" action="{{ $action }}" onsubmit="return confirm(@js($confirm))" class="inline">
    @csrf
    @method('DELETE')
    <button type="submit"
        {{ $attributes->class('inline-flex items-center rounded-lg px-3 py-1.5 text-xs font-semibold text-red-700 transition-colors hover:bg-red-50') }}>
        {{ $label }}
    </button>
</form>
