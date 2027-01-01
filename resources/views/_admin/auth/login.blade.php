<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk | RINO.NET Budgeting</title>
    <meta name="theme-color" content="#052659">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="icon" type="image/png" sizes="96x96" href="/favicon/favicon-96x96.png?v=1">
    <link rel="apple-touch-icon" sizes="180x180" href="/favicon/apple-touch-icon.png?v=1">
    <link rel="manifest" href="/favicon/site.webmanifest?v=1">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full rn-canvas text-slate-900 flex items-center justify-center p-4">
    <main class="w-full max-w-md rn-card rounded-2xl p-6 sm:p-8">
        <div class="flex flex-col items-center text-center mb-6">
            <img src="{{ asset('images/rinonet-logo.png') }}" alt="Logo RINO.NET" width="64" height="64" class="w-16 h-16 rounded-2xl object-cover bg-[#021024] mb-3 ring-2 ring-[#7DA0CA]/50 shadow-lg">
            <h1 class="text-2xl font-extrabold tracking-tight text-[#052659]">RINO.NET</h1>
            <p class="text-sm text-[#5483B3] mt-1">Masuk ke Sistem Budgeting & Kas Operasional</p>
        </div>

        @if ($errors->any())
            <div role="alert" class="mb-4 px-4 py-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-sm">
                {{ $errors->first() }}
            </div>
        @endif

        @if (session('error'))
            <div role="alert" class="mb-4 px-4 py-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-sm">
                {{ session('error') }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-sm font-semibold text-slate-800 mb-1.5">Username atau Email</label>
                <input id="email" name="email" type="text" value="{{ old('email') }}" required placeholder="Masukkan username atau email" autocomplete="username" autocorrect="off" autocapitalize="none" spellcheck="false" class="w-full min-h-[44px] rounded-lg px-3.5 py-2.5 text-slate-900 focus:border-primary-600 focus:ring-primary-600">
            </div>
            <div>
                <label for="password" class="block text-sm font-semibold text-slate-800 mb-1.5">Kata Sandi</label>
                <div style="position:relative;">
                    <input id="password" name="password" type="password" required placeholder="Masukkan kata sandi" autocomplete="current-password" style="padding-right:48px;" class="w-full min-h-[44px] rounded-lg px-3.5 py-2.5 text-slate-900 focus:border-primary-600 focus:ring-primary-600">
                    <button type="button" id="toggle-password" aria-label="Tampilkan kata sandi" aria-pressed="false"
                        style="position:absolute;right:2px;top:50%;transform:translateY(-50%);width:44px;height:44px;display:inline-flex;align-items:center;justify-content:center;border:0;background:transparent;padding:0;cursor:pointer;"
                        class="rounded-lg text-slate-500 hover:text-slate-800">
                        <svg data-eye-open width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                        <svg data-eye-closed width="20" height="20" style="display:none;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                        </svg>
                    </button>
                </div>
            </div>
            <label class="inline-flex items-center gap-2 min-h-[44px] text-xs text-slate-600 cursor-pointer select-none">
                <input type="hidden" name="remember" value="0">
                <input type="checkbox" name="remember" value="1" checked class="w-4 h-4 rounded border-slate-300 text-[#052659]">
                Ingatkan masuk
            </label>
            <button type="submit" class="btn-rn-primary w-full min-h-[46px] rounded-xl font-bold text-sm">
                Masuk
            </button>
        </form>
    </main>
    <script>
        (function () {
            const btn = document.getElementById('toggle-password');
            const input = document.getElementById('password');
            if (!btn || !input) return;
            btn.addEventListener('click', function () {
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.setAttribute('aria-pressed', show ? 'true' : 'false');
                btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
                btn.querySelector('[data-eye-open]').style.display = show ? 'none' : 'block';
                btn.querySelector('[data-eye-closed]').style.display = show ? 'block' : 'none';
            });
        })();
    </script>
    <script src="/js/a2hs-popover.js?v=1"
        data-app-name="Budgeting RinoNet"
        data-app-desc="Buka 1 ketuk langsung dari Layar Utama HP."
        data-icon="/favicon/favicon-96x96.png?v=1"
        data-sw="/sw.js"></script>
</body>
</html>
