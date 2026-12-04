<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Autentikasi') - {{ config('app.name', 'Perpustakaan Digital') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        [x-cloak] { display: none !important; }
        body { font-family: 'DM Sans', sans-serif; }
        .auth-page {
            background:
                radial-gradient(circle at 8% 12%, rgba(191,219,254,.7), transparent 27rem),
                radial-gradient(circle at 95% 90%, rgba(199,210,254,.55), transparent 25rem),
                #f3f6fb;
        }
        .auth-visual {
            background-image:
                linear-gradient(145deg, rgba(8, 29, 58, .91), rgba(13, 49, 91, .72) 55%, rgba(8, 29, 58, .52)),
                url('https://images.unsplash.com/photo-1507842217343-583bb7270b66?auto=format&fit=crop&w=1500&q=85');
            background-position: center;
            background-size: cover;
        }
        .auth-shadow { box-shadow: 0 28px 90px rgba(15, 35, 65, .13); }
        .auth-input {
            width: 100%; border: 1px solid #dbe3ef; border-radius: 12px;
            background: #f8fafc; padding: 13px 15px; color: #172b4d;
            outline: none; transition: .2s ease;
        }
        .auth-input:focus {
            border-color: #3979d8; background: white;
            box-shadow: 0 0 0 4px rgba(59,130,246,.11);
        }
        .auth-input::placeholder { color: #9aa8bb; }
        .auth-button {
            background: linear-gradient(110deg, #102f59, #1d4f91);
            box-shadow: 0 9px 20px rgba(16,47,89,.18);
            transition: .2s ease;
        }
        .auth-button:hover { transform: translateY(-1px); box-shadow: 0 12px 24px rgba(16,47,89,.24); }
    </style>
</head>
<body class="auth-page min-h-screen text-slate-800 antialiased">
    <main class="flex min-h-screen items-center justify-center p-3 sm:p-6 lg:p-8">
        <div class="auth-shadow grid w-full max-w-6xl overflow-hidden rounded-3xl bg-white lg:min-h-[690px] lg:grid-cols-[.95fr_1.05fr]">

            <!-- Visual panel -->
            <section class="auth-visual relative hidden min-h-[690px] flex-col justify-between overflow-hidden p-10 text-white lg:flex xl:p-14">
                <div class="absolute -left-24 top-1/3 h-72 w-72 rounded-full bg-blue-400/20 blur-3xl"></div>
                <div class="absolute -right-20 bottom-0 h-80 w-80 rounded-full bg-indigo-400/20 blur-3xl"></div>

                <a href="{{ url('/') }}" class="relative z-10 flex w-fit items-center gap-3">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl border border-white/20 bg-white/15 shadow-lg backdrop-blur">
                        <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                            <path d="M3 5.5C6.2 4.2 9.2 4.5 12 6.3v14c-2.8-1.8-5.8-2.1-9-.8v-14Zm18 0c-3.2-1.3-6.2-1-9 .8v14c2.8-1.8 5.8-2.1 9-.8v-14Z"/>
                            <path d="M6.5 8.5c1.5-.4 2.8-.2 4 .4M13.5 8.9c1.2-.6 2.5-.8 4-.4"/>
                        </svg>
                    </span>
                    <span class="leading-tight">
                        <span class="block text-base font-extrabold tracking-tight">Perpustakaan Digital</span>
                        <span class="mt-1 block text-xs text-blue-100/80">Your Digital Reading Space</span>
                    </span>
                </a>

                <div class="relative z-10 max-w-lg pb-4">
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-4 py-2 text-[10px] font-bold tracking-[.2em] text-blue-100 backdrop-blur">
                        <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                        A NEW WAY TO DISCOVER KNOWLEDGE
                    </span>
                    <h1 class="mt-7 text-4xl font-extrabold leading-[1.13] tracking-tight xl:text-5xl">
                        Setiap Buku<br>
                        Membuka Dunia<br>
                        <span class="text-blue-300">yang Baru.</span>
                    </h1>
                    <p class="mt-6 max-w-md text-sm leading-7 text-blue-50/85">
                        Temukan bacaan favorit, perluas wawasan, dan kelola aktivitas perpustakaan dalam satu tempat yang mudah digunakan.
                    </p>

                    <div class="mt-10 flex items-center gap-3 border-t border-white/20 pt-6">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/10">
                            <svg class="h-5 w-5 text-blue-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3v18m9-9H3"/><path d="m5 5 14 14"/></svg>
                        </span>
                        <div>
                            <p class="text-sm font-semibold">Baca. Pelajari. Berkembang.</p>
                            <p class="mt-1 text-xs text-blue-100/65">Semua pengetahuan dimulai dari satu halaman.</p>
                        </div>
                    </div>
                </div>

                <div class="relative z-10 flex items-center justify-between border-t border-white/20 pt-5 text-[11px] text-blue-100/70">
                    <span>© {{ date('Y') }} Perpustakaan Digital</span>
                    <span>READ · LEARN · GROW</span>
                </div>
            </section>

            <!-- Form panel -->
            <section class="flex items-center justify-center px-6 py-9 sm:px-10 lg:px-12 xl:px-16">
                <div class="w-full max-w-md">
                    <div class="mb-8 flex items-center gap-3 lg:hidden">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#153b70] text-white">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 5.5C6.2 4.2 9.2 4.5 12 6.3v14c-2.8-1.8-5.8-2.1-9-.8v-14Zm18 0c-3.2-1.3-6.2-1-9 .8v14c2.8-1.8 5.8-2.1 9-.8v-14Z"/></svg>
                        </span>
                        <span>
                            <span class="block font-extrabold text-slate-900">Perpustakaan Digital</span>
                            <span class="block text-xs text-slate-500">Your Digital Reading Space</span>
                        </span>
                    </div>

                    {{ $slot }}

                    <p class="mt-9 border-t border-slate-100 pt-5 text-center text-[11px] text-slate-400">
                        Sistem Informasi Perpustakaan Digital
                    </p>
                </div>
            </section>
        </div>
    </main>
</body>
</html>
