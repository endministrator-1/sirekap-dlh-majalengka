<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Petugas - SIREKAP DLH Majalengka</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="min-h-screen flex items-center justify-center bg-gradient-to-br from-green-700 to-green-900 px-4 py-8">
    <main class="w-full max-w-md bg-white rounded-2xl shadow-2xl p-8">
        <header class="text-center mb-7">
            <div class="inline-flex items-center justify-center w-14 h-14 bg-green-100 text-green-700 rounded-full text-2xl mb-3">
                <i class="fas fa-user-plus"></i>
            </div>
            <h1 class="text-2xl font-bold text-gray-800">Pendaftaran Petugas</h1>
            <p class="text-xs text-gray-500 mt-1">Buat akun untuk mengakses SIREKAP DLH Majalengka</p>
        </header>

        @if ($errors->any())
            <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-700 text-sm rounded-lg" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('register.post') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="name" class="block text-xs font-bold text-gray-700 uppercase mb-1.5">Nama Lengkap</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" autocomplete="name" maxlength="255" required
                    class="w-full px-4 py-3 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-green-600 outline-none">
            </div>

            <div>
                <label for="email" class="block text-xs font-bold text-gray-700 uppercase mb-1.5">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" maxlength="255" required
                    class="w-full px-4 py-3 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-green-600 outline-none">
            </div>

            <div>
                <label for="password" class="block text-xs font-bold text-gray-700 uppercase mb-1.5">Kata Sandi</label>
                <div class="relative">
                    <input id="password" type="password" name="password" autocomplete="new-password" minlength="8" maxlength="8" required
                        class="w-full px-4 pr-12 py-3 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-green-600 outline-none">
                    <button type="button" class="password-visibility absolute inset-y-0 right-0 px-4 text-gray-500 hover:text-green-700"
                        data-target="password" aria-label="Tampilkan kata sandi" aria-pressed="false">
                        <i class="fas fa-eye" aria-hidden="true"></i>
                    </button>
                </div>
                <p class="mt-2 text-[11px] leading-relaxed text-gray-500" id="passwordRequirements">
                    <span data-rule="length">Tepat 8 karakter</span>,
                    <span data-rule="uppercase">huruf kapital</span>,
                    <span data-rule="lowercase">huruf kecil</span>,
                    <span data-rule="number">angka</span>, dan
                    <span data-rule="symbol">simbol</span>
                </p>
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs font-bold text-gray-700 uppercase mb-1.5">Konfirmasi Kata Sandi</label>
                <div class="relative">
                    <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" maxlength="8" required
                        class="w-full px-4 pr-12 py-3 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-green-600 outline-none">
                    <button type="button" class="password-visibility absolute inset-y-0 right-0 px-4 text-gray-500 hover:text-green-700"
                        data-target="password_confirmation" aria-label="Tampilkan konfirmasi kata sandi" aria-pressed="false">
                        <i class="fas fa-eye" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            <div class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs rounded-lg">
                <i class="fas fa-circle-info mr-1"></i>
                Setelah mendaftar, Anda akan langsung masuk ke dashboard.
            </div>

            <button type="submit"
                class="w-full bg-green-700 hover:bg-green-800 text-white font-bold py-3 rounded-xl shadow-lg transition">
                <i class="fas fa-user-check mr-1"></i> Daftar Akun
            </button>
        </form>

        <p class="text-center text-sm text-gray-600 mt-6">
            Sudah memiliki akun?
            <a href="{{ route('login') }}" class="font-bold text-green-700 hover:text-green-900">Masuk</a>
        </p>
    </main>

    <script>
        const passwordInput = document.getElementById('password');
        const requirements = {
            length: value => value.length === 8,
            uppercase: value => /[A-Z]/.test(value),
            lowercase: value => /[a-z]/.test(value),
            number: value => /\d/.test(value),
            symbol: value => /[^A-Za-z0-9]/.test(value),
        };

        passwordInput.addEventListener('input', () => {
            Object.entries(requirements).forEach(([rule, check]) => {
                const item = document.querySelector(`[data-rule="${rule}"]`);
                const valid = check(passwordInput.value);
                item.classList.toggle('text-emerald-700', valid);
                item.classList.toggle('font-semibold', valid);
                item.classList.toggle('text-gray-500', !valid);
                item.dataset.valid = String(valid);
            });
        });

        document.querySelectorAll('.password-visibility').forEach(button => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.dataset.target);
                const visible = input.type === 'password';
                input.type = visible ? 'text' : 'password';
                button.setAttribute('aria-pressed', String(visible));
                button.setAttribute(
                    'aria-label',
                    `${visible ? 'Sembunyikan' : 'Tampilkan'} ${button.dataset.target === 'password'
                        ? 'kata sandi'
                        : 'konfirmasi kata sandi'}`
                );
                button.querySelector('i').classList.toggle('fa-eye', !visible);
                button.querySelector('i').classList.toggle('fa-eye-slash', visible);
            });
        });
    </script>
</body>
</html>
