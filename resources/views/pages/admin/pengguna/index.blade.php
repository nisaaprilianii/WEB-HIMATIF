@php
    use App\Enums\UserRole;
    use App\Enums\UserStatus;

    $adaFilter = array_filter($filter) !== [];
    $badgeStatus = ['aktif' => 'success', 'menunggu' => 'soft', 'nonaktif' => 'neutral'];
@endphp

<x-layouts.admin title="Pengguna">
    <x-admin.page-header title="Pengguna"
        subtitle="Akun login website. Akun mahasiswa dibuat lewat halaman Daftar Akun atau menu Data Mahasiswa." />

    <form method="GET"
        class="mb-6 grid grid-cols-1 items-end gap-3 rounded-2xl border border-stone-200 bg-white p-4 shadow-sm sm:grid-cols-2 xl:grid-cols-[1.6fr_1fr_1fr_auto]">
        <div class="relative sm:col-span-2 xl:col-span-1">
            <label for="q" class="sr-only">Cari</label>
            <x-ui.icon name="search"
                class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-brand-700" />
            <input type="search" id="q" name="q" value="{{ $filter['q'] ?? '' }}"
                placeholder="Cari nama, email, atau NIM..." class="form-control pl-10">
        </div>

        @foreach ([['name' => 'role', 'label' => 'Role', 'cases' => UserRole::cases()], ['name' => 'status', 'label' => 'Status', 'cases' => UserStatus::cases()]] as $select)
            <div>
                <label for="{{ $select['name'] }}"
                    class="mb-1 block text-xs font-semibold text-stone-600">{{ $select['label'] }}</label>
                <select id="{{ $select['name'] }}" name="{{ $select['name'] }}" class="form-control">
                    <option value="">Semua</option>
                    @foreach ($select['cases'] as $case)
                        <option value="{{ $case->value }}" @selected(($filter[$select['name']] ?? '') === $case->value)>{{ $case->label() }}</option>
                    @endforeach
                </select>
            </div>
        @endforeach

        <div class="flex gap-2">
            <button type="submit"
                class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl border border-brand-200 bg-brand-100 px-5 py-2.5 text-sm font-semibold text-brand-800 hover:bg-brand-200">
                <x-ui.icon name="funnel" class="size-4" /> Filter
            </button>
            @if ($adaFilter)
                <a href="{{ route('admin.pengguna.index') }}"
                    class="inline-flex items-center rounded-xl px-3 text-sm font-semibold text-stone-500 hover:text-brand-800">Reset</a>
            @endif
        </div>
    </form>

    <section class="rounded-2xl border border-stone-200 bg-white shadow-sm">
        @if ($penggunas->isEmpty())
            <div class="p-5">
                <x-ui.empty-state icon="search" title="Tidak ada akun yang cocok"
                    message="Coba kata kunci atau filter lain." />
            </div>
        @else
            <div class="overflow-x-auto rounded-2xl">
                <table class="w-full min-w-205 text-left text-sm">
                    <thead class="bg-brand-100 text-stone-900">
                        <tr>
                            <th class="px-5 py-3.5 font-bold">Nama</th>
                            <th class="px-5 py-3.5 font-bold">Email</th>
                            <th class="px-5 py-3.5 font-bold">NIM</th>
                            <th class="px-5 py-3.5 font-bold">Role</th>
                            <th class="px-5 py-3.5 font-bold">Status</th>
                            <th class="px-5 py-3.5 font-bold">Login Terakhir</th>
                            <th class="px-5 py-3.5"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($penggunas as $pengguna)
                            <tr class="hover:bg-stone-50/60">
                                <td class="px-5 py-3.5 font-medium text-stone-900">
                                    {{ $pengguna->name }}
                                    @if ($pengguna->is(auth()->user()))
                                        <span class="text-xs font-normal text-stone-500">(Anda)</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-stone-700">{{ $pengguna->email }}</td>
                                <td class="px-5 py-3.5 text-stone-700 tabular-nums">
                                    {{ $pengguna->mahasiswa?->nim ?? '–' }}</td>
                                <td class="px-5 py-3.5"><x-ui.badge
                                        :variant="$pengguna->role === UserRole::Mahasiswa ? 'neutral' : 'soft'">{{ $pengguna->role->label() }}</x-ui.badge>
                                    @if ($pengguna->mahasiswa?->bph_aktif)
                                        <x-ui.badge variant="info">BPH</x-ui.badge>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5"><x-ui.badge dot
                                        :variant="$badgeStatus[$pengguna->status->value]">{{ $pengguna->status->label() }}</x-ui.badge></td>
                                <td class="px-5 py-3.5 text-stone-600">
                                    {{ $pengguna->last_login_at?->diffForHumans() ?? 'Belum pernah' }}</td>
                                <td class="px-5 py-3.5 text-right">
                                    <x-ui.button :href="route('admin.pengguna.edit', $pengguna)" variant="outline" size="sm"
                                        icon="pencil">Atur</x-ui.button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <x-ui.pagination :paginator="$penggunas" />
</x-layouts.admin>
