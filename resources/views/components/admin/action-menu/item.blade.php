{{--
    Item menu aksi. Dengan `delete` → jadi form DELETE berkonfirmasi.
--}}
@props(['href', 'icon', 'delete' => false, 'confirm' => 'Yakin ingin menghapus data ini?'])

@php($classes = 'flex w-full items-center gap-2.5 px-4 py-2 text-left transition-colors ' . ($delete ? 'text-red-600 hover:bg-red-50' : 'text-stone-700 hover:bg-stone-50'))

@if ($delete)
    <form method="POST" action="{{ $href }}" onsubmit="return confirm(@js($confirm))">
        @csrf
        @method('DELETE')
        <button type="submit" class="{{ $classes }}"><x-ui.icon :name="$icon" class="size-4" />
            {{ $slot }}</button>
    </form>
@else
    {{-- $attributes: mis. target="_blank" --}}
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}><x-ui.icon :name="$icon"
            class="size-4" /> {{ $slot }}</a>
@endif
