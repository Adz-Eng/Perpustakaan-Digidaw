<x-guest-layout>
    <div class="mb-8">
        <p class="text-xs font-extrabold tracking-[.2em] text-blue-600">SELAMAT DATANG KEMBALI</p>
        <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-[2rem]">Masuk ke Akun</h2>
        <p class="mt-2 text-sm leading-6 text-slate-500">Masukkan email dan password untuk melanjutkan ke perpustakaan
            digital.</p>
    </div>

    <x-auth-session-status class="mb-5 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        <div>
            <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">Email</label>
            <!-- Border luar dengan warna slate-300 yang lebih pekat -->
            <div
                class="flex items-stretch overflow-hidden rounded-xl border border-slate-300 bg-slate-50/70 focus-within:border-indigo-500 focus-within:ring-2 focus-within:ring-indigo-500/20">
                <!-- Kotak Ikon dengan garis pemisah kanan yang juga lebih pekat -->
                <span
                    class="flex items-center justify-center border-r border-slate-300 bg-slate-100/80 px-4 text-slate-500">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <rect x="3" y="5" width="18" height="14" rx="2" />
                        <path d="m4 7 8 6 8-6" />
                    </svg>
                </span>
                <!-- Input dengan atribut autofocus agar langsung fokus ke sini, border dimatikan mutlak -->
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                    autocomplete="username" placeholder="nama@email.com" style="border: none !important;"
                    class="w-full bg-transparent px-4 py-3 text-sm text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-0">
            </div>
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <label for="password" class="mb-2 block text-sm font-semibold text-slate-700">Password</label>
            <div
                class="flex items-stretch overflow-hidden rounded-xl border border-slate-300 bg-slate-50/70 focus-within:border-indigo-500 focus-within:ring-2 focus-within:ring-indigo-500/20">
                <!-- Kotak Ikon -->
                <span
                    class="flex items-center justify-center border-r border-slate-300 bg-slate-100/80 px-4 text-slate-500">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                        <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                    </svg>
                </span>
                <!-- Input password (tanpa autofocus) -->
                <input id="password" name="password" type="password" required autocomplete="current-password"
                    placeholder="••••••••" style="border: none !important;"
                    class="w-full bg-transparent px-4 py-3 text-sm text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-0">
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <label for="remember_me" class="flex cursor-pointer items-center gap-2.5 text-sm text-slate-600">
            <input id="remember_me" type="checkbox" name="remember"
                class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
            Ingat saya
        </label>

        <button type="submit"
            class="auth-button flex w-full items-center justify-center gap-2 rounded-xl px-5 py-3.5 text-sm font-bold text-white">
            Masuk ke Akun
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M5 12h14m-6-6 6 6-6 6" />
            </svg>
        </button>
    </form>

    <div class="mt-8 text-center">
        <p class="text-sm text-slate-500">Belum punya akun?
            <a href="{{ route('register') }}" class="font-bold text-blue-600 transition hover:text-blue-800">Daftar
                sekarang</a>
        </p>
    </div>

    <script>
        document.querySelectorAll('[data-toggle-password]').forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.dataset.togglePassword);
                input.type = input.type === 'password' ? 'text' : 'password';
                button.setAttribute('aria-label', input.type === 'password' ? 'Tampilkan password' :
                    'Sembunyikan password');
            });
        });
    </script>
</x-guest-layout>
