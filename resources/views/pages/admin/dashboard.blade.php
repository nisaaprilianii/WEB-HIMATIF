<x-layouts.admin title="Dashboard">
    <div class="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-stone-900 sm:text-3xl">Selamat Datang,
                {{ str(auth()->user()->name)->before(' ') }}!</h1>
            <p class="mt-1 text-sm text-stone-600">Kelola informasi, kegiatan, anggota, dan berbagai kebutuhan HIMATIF
                melalui dashboard ini.</p>
        </div>
        <p class="flex shrink-0 items-center gap-2 text-sm font-bold text-stone-900">
            <x-ui.icon name="calendar" class="size-5 text-brand-500" />
            {{ now()->locale('id')->translatedFormat('l, d F Y') }}
        </p>
    </div>

    <div class="mb-8 grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-5">
        @foreach ($stats as $stat)
            <x-admin.stat-card :label="$stat['label']" :value="$stat['value']" :icon="$stat['icon']" :tone="$stat['tone']" />
        @endforeach
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        <x-admin.panel title="Perlu Perhatian" icon="bell">
            @forelse ($perhatian as $item)
                <a href="{{ $item['href'] }}"
                    class="mb-3 flex items-center gap-4 rounded-xl border border-brand-200 bg-brand-50 p-4 transition-colors last:mb-0 hover:bg-brand-100">
                    <span
                        class="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-800 text-white">
                        <x-ui.icon :name="$item['icon']" class="size-5" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-bold text-stone-900">{{ $item['title'] }}</span>
                        <span class="block text-xs text-stone-600">{{ $item['text'] }}</span>
                    </span>
                    <x-ui.icon name="chevron-right" class="size-5 text-brand-700" />
                </a>
            @empty
                <x-ui.empty-state compact icon="check-circle" class="border-none bg-stone-50"
                    title="Belum ada yang perlu ditindaklanjuti"
                    message="Sertifikat PEKMAT, aspirasi baru, rapat hari ini, dan absensi yang menunggu verifikasi akan muncul di sini." />
            @endforelse
        </x-admin.panel>

        <x-admin.panel title="Kegiatan Terdekat" icon="calendar">
            <x-ui.empty-state compact icon="calendar" class="border-none bg-stone-50" title="Belum ada kegiatan"
                message="Agenda yang akan datang tampil di sini setelah modul Agenda dibuat." />
        </x-admin.panel>

               <x-admin.panel title="Rapat Mendatang" icon="clock" :href="$rapatMendatang->isNotEmpty() ? route('admin.rapat.index', ['waktu' => 'mendatang']) : null">
            @forelse ($rapatMendatang as $rapat)
                <a href="{{ route('admin.rapat.show', $rapat) }}"
                    class="mb-3 flex items-center gap-4 rounded-xl border border-stone-200 p-4 transition-colors last:mb-0 hover:border-brand-300 hover:bg-stone-50">
                    <span
                        class="flex size-14 shrink-0 flex-col items-center justify-center rounded-xl bg-brand-100 text-brand-800">
                        <span class="text-lg leading-none font-extrabold">{{ $rapat->tanggal->format('d') }}</span>
                        <span
                            class="text-[10px] font-bold uppercase">{{ $rapat->tanggal->locale('id')->translatedFormat('M') }}</span>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-bold text-stone-900">{{ $rapat->judul }}</span>
                        <span class="block text-xs text-stone-600">{{ $rapat->waktuLabel() }} &middot;
                            {{ $rapat->lokasi ?: ($rapat->tautan_online ? 'Online' : 'Lokasi belum ditentukan') }}</span>
                        <span class="mt-1.5 flex flex-wrap items-center gap-1.5">
                            <x-ui.badge :variant="$rapat->jenis->badge()">{{ $rapat->sasaranLabel() }}</x-ui.badge>
                            @if ($rapat->tanggal->isToday())
                                <x-ui.badge variant="solid">Hari ini</x-ui.badge>
                            @endif
                        </span>
                    </span>
                    <x-ui.icon name="chevron-right" class="size-5 shrink-0 text-brand-700" />
                </a>
            @empty
                <x-ui.empty-state compact icon="clock" class="border-none bg-stone-50" title="Belum ada rapat mendatang"
                    message="Rapat yang dijadwalkan untuk Anda akan tampil di sini." />
            @endforelse
        </x-admin.panel>
    </div>
</x-layouts.admin>
