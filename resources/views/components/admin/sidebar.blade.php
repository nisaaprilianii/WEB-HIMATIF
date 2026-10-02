{{-- Sidebar admin. Menu dari config/himatif.php → 'admin_nav'. --}}
@php
    $link = function (array $item) {
        // 'admin.periode.index' → aktif juga di admin.periode.create/edit.
        $pattern = $item['route'] ? preg_replace('/\.index$/', '.*', $item['route']) : null;
        $active = $pattern && request()->routeIs($pattern);

        return [
            'href' => $item['route'] ? route($item['route']) : null,
            'class' => match (true) {
                $active => 'bg-brand-100 font-bold text-brand-800',
                $item['route'] !== null => 'font-medium text-stone-700 hover:bg-stone-50 hover:text-brand-800',
                default => 'cursor-not-allowed font-medium text-stone-400',
            },
            'active' => $active,
        ];
    };
@endphp

{{-- Overlay mobile --}}
<div x-show="sidebar" x-cloak x-on:click="sidebar = false" x-transition.opacity
    class="fixed inset-0 z-30 bg-black/40 lg:hidden"></div>

<aside x-bind:class="sidebar ? 'translate-x-0' : 'translate-x-[-110%]'"
    class="fixed inset-y-3 left-3 z-40 flex w-72 shrink-0 translate-x-[-110%] flex-col rounded-3xl bg-white p-5 transition-transform lg:sticky lg:top-5 lg:inset-y-auto lg:h-[calc(100vh-6.5rem)] lg:translate-x-0">
    <nav class="-mr-2 flex-1 space-y-5 overflow-y-auto pr-2" aria-label="Menu admin">
        @foreach (config('himatif.admin_nav') as $entry)
            @if (isset($entry['group']))
                <div>
                    <p class="mb-1.5 px-4 text-xs font-bold tracking-wider text-stone-900 uppercase">
                        {{ $entry['group'] }}</p>
                    <ul class="space-y-1">
                        @foreach ($entry['items'] as $item)
                            @continue(isset($item['can']) && auth()->user()->cannot($item['can']))
                            @php($l = $link($item))
                            <li>
                                @if ($l['href'])
                                    <a href="{{ $l['href'] }}"
                                        @if ($l['active']) aria-current="page" @endif
                                        class="flex items-center gap-3 rounded-xl px-4 py-2 text-sm transition-colors {{ $l['class'] }}">
                                        <x-ui.icon :name="$item['icon']" class="size-5" /> {{ $item['label'] }}
                                    </a>
                                @else
                                    <span
                                        class="flex items-center gap-3 rounded-xl px-4 py-2 text-sm {{ $l['class'] }}"
                                        title="Fitur belum tersedia">
                                        <x-ui.icon :name="$item['icon']" class="size-5" /> {{ $item['label'] }}
                                        <span
                                            class="ml-auto rounded bg-stone-100 px-1.5 py-0.5 text-[10px] font-semibold text-stone-500">Segera</span>
                                    </span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @else
                @php($l = $link($entry))
                <a href="{{ $l['href'] }}" @if ($l['active']) aria-current="page" @endif
                    class="flex items-center gap-3 rounded-xl px-4 py-3 text-sm transition-colors {{ $l['class'] }}">
                    <x-ui.icon :name="$entry['icon']" class="size-5" /> {{ $entry['label'] }}
                </a>
            @endif
        @endforeach
    </nav>

    <form method="POST" action="{{ route('logout') }}" class="mt-4 border-t border-stone-100 pt-4">
        @csrf
        <button type="submit"
            class="flex w-full items-center gap-3 rounded-xl px-4 py-2.5 text-sm font-medium text-stone-700 hover:bg-brand-50 hover:text-brand-800">
            <x-ui.icon name="logout" class="size-5 text-brand-700" /> Keluar
        </button>
    </form>
</aside>
