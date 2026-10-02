{{--
    Input gambar + pratinjau gambar yang tersimpan + opsi hapus.
    <x-form.image name="logo" label="Logo" :current="$departemen->logo ? $departemen->logoUrl() : null" />
    Checkbox hapus bernama "hapus_{name}".
--}}
@props(['name', 'label', 'current' => null, 'hint' => 'JPG, PNG, atau WEBP.'])

<x-form.field :name="$name" :label="$label" :hint="$hint">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
        @if ($current)
            <img src="{{ $current }}" alt=""
                class="h-20 w-32 shrink-0 rounded-lg border border-stone-200 object-cover">
        @endif
        <div class="flex-1 space-y-2">
            <input type="file" id="{{ $name }}" name="{{ $name }}"
                accept="image/jpeg,image/png,image/webp" @if ($errors->has($name)) aria-invalid="true" @endif
                class="form-control file:mr-3 file:rounded-lg file:border-0 file:bg-brand-100 file:px-3 file:py-1 file:text-sm file:font-semibold file:text-brand-800">
            @if ($current)
                <x-form.checkbox :name="'hapus_' . $name" label="Hapus gambar saat ini" />
            @endif
        </div>
    </div>
</x-form.field>
