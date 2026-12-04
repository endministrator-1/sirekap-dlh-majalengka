<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - SIREKAP DLH Majalengka</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="min-h-screen flex items-center justify-center bg-linear-to-br from-green-700 to-green-900 px-4 py-8">

    <main class="w-full max-w-md bg-white rounded-2xl shadow-2xl overflow-hidden p-8">
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 bg-green-100 text-green-700 rounded-full text-3xl mb-3 shadow-inner">
                <i class="fas fa-leaf"></i>
            </div>
            <h2 class="text-2xl font-bold text-gray-800">Login Admin DLH Majalengka</h2>
            <p class="text-xs text-gray-500 mt-1">Halaman khusus petugas untuk mengelola data retribusi</p>
        </div>

        @if ($errors->any())
            <div class="mb-4 p-3 bg-red-100 border border-red-400 text-red-700 text-xs rounded-lg">
                {{ $errors->first() }}
            </div>
        @endif
        @if (session('status'))
            <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs rounded-lg">
                {{ session('status') }}
            </div>
        @endif

        <form action="{{ route('login.post') }}" method="POST" class="space-y-5">
            @csrf
            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1.5">Email Admin / Petugas</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">
                        <i class="fas fa-envelope"></i>
                    </span>
                    <input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required
                        class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-green-600 focus:border-green-600 outline-none">
                </div>
            </div>

            <div>
                <div class="mb-1.5 flex items-center justify-between">
                    <label for="loginPassword" class="block text-xs font-bold text-gray-700 uppercase">Kata Sandi</label>
                    <a href="{{ route('password.request') }}" class="text-xs font-bold text-green-700 hover:text-green-900">Lupa Kata Sandi?</a>
                </div>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">
                        <i class="fas fa-lock"></i>
                    </span>
                    <input id="loginPassword" type="password" name="password" autocomplete="current-password" required
                        class="w-full pl-10 pr-12 py-3 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-green-600 focus:border-green-600 outline-none">
                    <button type="button" id="toggleLoginPassword" aria-label="Tampilkan kata sandi" aria-pressed="false"
                        class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-400 hover:text-green-700">
                        <i class="fas fa-eye" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            <button type="submit"
                class="w-full bg-green-700 hover:bg-green-800 text-white font-bold py-3 rounded-xl shadow-lg transition flex items-center justify-center gap-2">
                <i class="fas fa-sign-in-alt"></i> Masuk ke Dashboard
            </button>
        </form>

        <p class="text-center text-sm text-gray-600 mt-6">
            Belum memiliki akun?
            <a href="{{ route('register') }}" class="font-bold text-green-700 hover:text-green-900">Daftar petugas</a>
        </p>
    </main>

    <script>
        const loginPassword = document.getElementById('loginPassword');
        const toggleLoginPassword = document.getElementById('toggleLoginPassword');

        toggleLoginPassword.addEventListener('click', () => {
            const visible = loginPassword.type === 'password';
            loginPassword.type = visible ? 'text' : 'password';
            toggleLoginPassword.setAttribute('aria-pressed', String(visible));
            toggleLoginPassword.setAttribute('aria-label', `${visible ? 'Sembunyikan' : 'Tampilkan'} kata sandi`);
            toggleLoginPassword.querySelector('i').classList.toggle('fa-eye', !visible);
            toggleLoginPassword.querySelector('i').classList.toggle('fa-eye-slash', visible);
        });
    </script>
</body>
</html>
