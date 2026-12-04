<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sesi Berakhir - SIREKAP DLH Majalengka</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-100 flex items-center justify-center px-4">
    <main class="w-full max-w-md rounded-2xl bg-white p-8 text-center shadow-xl">
        <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-amber-100 text-amber-700">
            <i class="fas fa-clock text-2xl" aria-hidden="true"></i>
        </div>
        <h1 class="text-xl font-bold text-gray-800">Sesi login telah berakhir</h1>
        <p class="mt-2 text-sm leading-6 text-gray-600">
            Muat ulang halaman login, lalu masuk kembali untuk melanjutkan.
        </p>
        <a href="{{ route('login') }}"
            class="mt-6 inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 py-3 text-sm font-bold text-white hover:bg-emerald-800">
            <i class="fas fa-arrow-rotate-right" aria-hidden="true"></i> Kembali ke Login
        </a>
    </main>
</body>
</html>
