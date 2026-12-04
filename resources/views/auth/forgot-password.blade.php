<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Kata Sandi - SIREKAP DLH Majalengka</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="min-h-screen flex items-center justify-center bg-linear-to-br from-green-700 to-green-900 px-4 py-8">
    <main class="w-full max-w-md bg-white rounded-2xl shadow-2xl p-8">
        <div class="text-center mb-7">
            <div class="inline-flex items-center justify-center w-16 h-16 bg-green-100 text-green-700 rounded-full text-3xl mb-3 shadow-inner">
                <i class="fas fa-key"></i>
            </div>
            <h1 class="text-2xl font-bold text-gray-800">Reset Kata Sandi</h1>
            <p class="text-xs text-gray-500 mt-1">Masukkan email akun dan kata sandi baru.</p>
        </div>

        @if ($errors->any())
            <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-700 text-xs rounded-lg" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('password.reset') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="forgotEmail" class="block text-xs font-bold text-gray-700 uppercase mb-1.5">Email Admin / Petugas</label>
                <div class="relative">
                    <i class="fas fa-envelope absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400" aria-hidden="true"></i>
                    <input id="forgotEmail" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required
                        class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-green-600 focus:border-green-600 outline-none">
                </div>
            </div>

            <div>
                <label for="forgotPassword" class="block text-xs font-bold text-gray-700 uppercase mb-1.5">Kata Sandi Baru</label>
                <div class="relative">
                    <i class="fas fa-lock absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400" aria-hidden="true"></i>
                    <input id="forgotPassword" type="password" name="password" minlength="8" maxlength="8" autocomplete="new-password" required
                        class="w-full pl-10 pr-12 py-3 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-green-600 focus:border-green-600 outline-none">
                    <button type="button" class="password-visibility absolute inset-y-0 right-0 px-4 text-gray-500 hover:text-green-700"
                        data-target="forgotPassword" aria-label="Tampilkan kata sandi baru" aria-pressed="false">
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
                <label for="forgotPasswordConfirmation" class="block text-xs font-bold text-gray-700 uppercase mb-1.5">Konfirmasi Kata Sandi Baru</label>
                <div class="relative">
                    <i class="fas fa-lock absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400" aria-hidden="true"></i>
                    <input id="forgotPasswordConfirmation" type="password" name="password_confirmation" minlength="8" maxlength="8" autocomplete="new-password" required
                        class="w-full pl-10 pr-12 py-3 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-green-600 focus:border-green-600 outline-none">
                    <button type="button" class="password-visibility absolute inset-y-0 right-0 px-4 text-gray-500 hover:text-green-700"
                        data-target="forgotPasswordConfirmation" aria-label="Tampilkan konfirmasi kata sandi" aria-pressed="false">
                        <i class="fas fa-eye" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            <button type="submit"
                class="w-full bg-green-700 hover:bg-green-800 text-white font-bold py-3 rounded-xl shadow-lg transition flex items-center justify-center gap-2">
                <i class="fas fa-rotate"></i> Reset Kata Sandi
            </button>
        </form>

        <p class="text-center text-sm text-gray-600 mt-6">
            <a href="{{ route('login') }}" class="font-bold text-green-700 hover:text-green-900">Kembali ke Login</a>
        </p>
    </main>

    <script>
        const forgotPassword = document.getElementById('forgotPassword');
        const requirements = {
            length: value => value.length === 8,
            uppercase: value => /[A-Z]/.test(value),
            lowercase: value => /[a-z]/.test(value),
            number: value => /\d/.test(value),
            symbol: value => /[^A-Za-z0-9]/.test(value),
        };

        forgotPassword.addEventListener('input', () => {
            Object.entries(requirements).forEach(([rule, check]) => {
                const item = document.querySelector(`[data-rule="${rule}"]`);
                const valid = check(forgotPassword.value);
                item.classList.toggle('text-emerald-700', valid);
                item.classList.toggle('font-semibold', valid);
                item.classList.toggle('text-gray-500', !valid);
            });
        });

        document.querySelectorAll('.password-visibility').forEach(button => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.dataset.target);
                const visible = input.type === 'password';
                input.type = visible ? 'text' : 'password';
                button.setAttribute('aria-pressed', String(visible));
                button.setAttribute('aria-label', `${visible ? 'Sembunyikan' : 'Tampilkan'} kata sandi`);
                button.querySelector('i').classList.toggle('fa-eye', !visible);
                button.querySelector('i').classList.toggle('fa-eye-slash', visible);
            });
        });
    </script>
</body>
</html>
