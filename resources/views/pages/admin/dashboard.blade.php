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
            <x-ui.empty-state compact icon="check-circle" class="border-none bg-stone-50"
                title="Belum ada yang perlu ditindaklanjuti"
                message="Materi draft, aspirasi baru, rapat hari ini, dan absensi yang menunggu verifikasi akan muncul di sini." />
        </x-admin.panel>

        <x-admin.panel title="Kegiatan Terdekat" icon="calendar">
            <x-ui.empty-state compact icon="calendar" class="border-none bg-stone-50" title="Belum ada kegiatan"
                message="Agenda yang akan datang tampil di sini setelah modul Agenda dibuat." />
        </x-admin.panel>

        <x-admin.panel title="Rapat Mendatang" icon="clock">
            <x-ui.empty-state compact icon="clock" class="border-none bg-stone-50" title="Belum ada rapat"
                message="Jadwal rapat tampil di sini setelah modul Rapat dibuat." />
        </x-admin.panel>
    </div>
</x-layouts.admin>
