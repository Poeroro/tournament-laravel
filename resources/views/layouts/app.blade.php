<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title>@yield('title', 'Tourney — Championship Manager')</title>
    <meta name="description" content="Tournament manager built with Laravel & Tailwind">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=Sora:wght@600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root { --brand: #10b981; --brand2: #8b5cf6; }
        body { font-family: 'Inter', ui-sans-serif, system-ui, sans-serif; }
        .font-display { font-family: 'Sora', 'Inter', sans-serif; }
        .glass { background: rgba(255,255,255,0.72); backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px); }
        .champ-bg {
            background:
                radial-gradient(1200px 600px at 100% -10%, rgba(139,92,246,0.12), transparent 60%),
                radial-gradient(1000px 500px at -10% 10%, rgba(16,185,129,0.13), transparent 55%),
                linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
        }
        .touch { min-height: 44px; }
        /* Hide number input spinners */
        input[type=number]::-webkit-inner-spin-button, input[type=number]::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
    </style>
</head>
<body class="champ-bg min-h-screen text-slate-800 antialiased">

    {{-- Navbar --}}
    <header class="sticky top-0 z-40 glass border-b border-white/60">
        <div class="mx-auto max-w-6xl px-4 h-16 flex items-center gap-4">
            <a href="{{ route('tournaments.index') }}" class="flex items-center gap-2 font-display text-xl font-extrabold tracking-tight">
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-500 to-violet-500 text-white shadow-lg shadow-emerald-500/30">🏆</span>
                <span>Tourney</span>
            </a>
            <nav class="ml-2 hidden sm:flex items-center gap-1 text-sm font-semibold text-slate-600">
                <a href="{{ route('tournaments.index') }}" class="rounded-lg px-3 py-2 hover:bg-white/70 hover:text-slate-900 transition">Tournaments</a>
            </nav>
            <div class="ml-auto flex items-center gap-2">
                @if(session('admin_authed'))
                    <a href="{{ route('admin.tournaments.index') }}" class="touch inline-flex items-center rounded-xl bg-slate-900 px-4 text-sm font-semibold text-white shadow hover:bg-slate-800 transition">Admin</a>
                    <form method="POST" action="{{ route('admin.logout') }}">@csrf
                        <button class="touch inline-flex items-center rounded-xl px-3 text-sm font-semibold text-slate-500 hover:text-slate-900 transition">Logout</button>
                    </form>
                @else
                    <a href="{{ route('admin.tournaments.index') }}?token={{ config('app.admin_token') }}" class="touch inline-flex items-center rounded-xl border border-slate-300 bg-white/70 px-4 text-sm font-semibold text-slate-700 hover:bg-white transition">Admin Login</a>
                @endif
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-8">
        @if(session('ok'))
            <div class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800 shadow-sm">
                ✓ {{ session('ok') }}
            </div>
        @endif
        @yield('content')
    </main>

    <footer class="mx-auto max-w-6xl px-4 py-10 text-center text-xs text-slate-400">
        Built with Laravel + Tailwind · Championship Light
    </footer>
</body>
</html>
