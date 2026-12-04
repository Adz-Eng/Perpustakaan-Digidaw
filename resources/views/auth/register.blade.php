<x-guest-layout>
    <div class="mb-7">
        <p class="text-xs font-extrabold tracking-[.2em] text-blue-600">GABUNG BERSAMA KAMI</p>
        <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-[2rem]">Buat Akun Baru</h2>
        <p class="mt-2 text-sm leading-6 text-slate-500">Daftarkan akun untuk mulai menggunakan layanan perpustakaan.</p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <div>
            <label for="name" class="mb-2 block text-sm font-semibold text-slate-700">Nama Lengkap</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus autocomplete="name" placeholder="Masukkan nama lengkap" class="auth-input">
            <x-input-error :messages="$errors->get('name')" class="mt-2"/>
        </div>

        <div>
            <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username" placeholder="nama@email.com" class="auth-input">
            <x-input-error :messages="$errors->get('email')" class="mt-2"/>
        </div>

        <div>
            <label for="password" class="mb-2 block text-sm font-semibold text-slate-700">Password</label>
            <div class="relative">
                <input id="password" name="password" type="password" required autocomplete="new-password" placeholder="Minimal 8 karakter" class="auth-input pr-12">
                <button type="button" data-toggle-password="password" class="absolute inset-y-0 right-0 flex items-center px-4 text-slate-400 transition hover:text-blue-600" aria-label="Tampilkan password">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2"/>
        </div>

        <div>
            <label for="password_confirmation" class="mb-2 block text-sm font-semibold text-slate-700">Konfirmasi Password</label>
            <div class="relative">
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" placeholder="Ulangi password" class="auth-input pr-12">
                <button type="button" data-toggle-password="password_confirmation" class="absolute inset-y-0 right-0 flex items-center px-4 text-slate-400 transition hover:text-blue-600" aria-label="Tampilkan password">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2"/>
        </div>

        <button type="submit" class="auth-button mt-2 flex w-full items-center justify-center gap-2 rounded-xl px-5 py-3.5 text-sm font-bold text-white">
            Buat Akun
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
        </button>
    </form>

    <div class="mt-7 text-center">
        <p class="text-sm text-slate-500">Sudah punya akun?
            <a href="{{ route('login') }}" class="font-bold text-blue-600 transition hover:text-blue-800">Masuk sekarang</a>
        </p>
    </div>

    <script>
        document.querySelectorAll('[data-toggle-password]').forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.dataset.togglePassword);
                input.type = input.type === 'password' ? 'text' : 'password';
                button.setAttribute('aria-label', input.type === 'password' ? 'Tampilkan password' : 'Sembunyikan password');
            });
        });
    </script>
</x-guest-layout>
