@props(['title' => 'Dashboard'])

<!DOCTYPE html>
<html lang="id">

<head>
    <x-site.head :title="$title . ' · Admin'" />
</head>

<body x-data="{ sidebar: false }"
    class="min-h-screen bg-brand-800 font-sans text-stone-800 antialiased selection:bg-brand-800 selection:text-white">
    <x-admin.topbar />

    <div class="flex gap-5 px-3 pb-5 sm:px-5">
        <x-admin.sidebar />

        <main class="min-h-[calc(100vh-6.5rem)] min-w-0 flex-1 rounded-3xl bg-white p-5 sm:p-8">
            <x-ui.alert />
            {{ $slot }}
        </main>
    </div>
</body>

</html>
