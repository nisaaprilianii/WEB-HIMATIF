@php($user = auth()->user())

<header class="flex items-center gap-4 px-3 py-4 text-white sm:px-5">
    <button type="button" x-on:click="sidebar = !sidebar" class="rounded-lg p-2 hover:bg-white/10 lg:hidden"
        aria-label="Buka menu">
        <x-ui.icon name="menu" class="size-6" />
    </button>

    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3">
        <img src="{{ asset('images/brand/logo.png') }}" alt="Logo HIMATIF" class="size-11 object-contain">
        <span class="leading-tight">
            <span class="block text-xl font-extrabold">{{ config('himatif.name') }}</span>
            <span class="block text-xs text-white/80">Teknik Informatika</span>
        </span>
    </a>

    <div class="ml-auto flex items-center gap-3" x-data="{ open: false }" x-on:click.outside="open = false">
        <a href="{{ route('home') }}"
            class="hidden items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-medium text-white/80 hover:bg-white/10 hover:text-white sm:inline-flex">
            <x-ui.icon name="home" class="size-4" /> Lihat Situs
        </a>
        <span class="hidden h-8 w-px bg-white/20 sm:block"></span>
        <button type="button" x-on:click="open = !open"
            class="flex items-center gap-3 rounded-xl px-2 py-1.5 hover:bg-white/10" x-bind:aria-expanded="open">
            <span class="flex size-10 items-center justify-center rounded-full border-2 border-white/80">
                <x-ui.icon name="user" class="size-5" />
            </span>
            <span class="hidden text-left leading-tight sm:block">
                <span class="block text-sm font-bold">{{ $user->name }}</span>
                <span class="block text-xs text-white/75">{{ $user->role->label() }}</span>
            </span>
            <x-ui.icon name="chevron-down" class="size-4" />
        </button>

        <div x-show="open" x-cloak x-transition.opacity
            class="absolute top-16 right-5 z-40 w-48 rounded-xl border border-stone-100 bg-white py-2 text-sm text-stone-800 shadow-xl">
            <a href="{{ route('home') }}" class="block px-4 py-2 hover:bg-brand-50 sm:hidden">Lihat Situs</a>
            <a href="{{ route('profil.show') }}"
                class="flex items-center gap-2 px-4 py-2 hover:bg-brand-50 hover:text-brand-800">
                <x-ui.icon name="user" class="size-4" /> Profil Saya
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                    class="flex w-full items-center gap-2 px-4 py-2 text-left hover:bg-brand-50 hover:text-brand-800">
                    <x-ui.icon name="logout" class="size-4" /> Keluar
                </button>
            </form>
        </div>
    </div>
</header>
