<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title>@yield('title', 'Tourney — Neon Bracket Manager')</title>
    <meta name="description" content="Tournament manager built with Laravel & Tailwind">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;700;800;900&family=Rajdhani:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen text-slate-200 antialiased">

    {{-- Navbar --}}
    <header class="glass sticky top-0 z-40 border-b border-white/10">
        <div class="mx-auto flex h-16 max-w-6xl items-center gap-4 px-4">
            <a href="{{ route('tournaments.index') }}" class="flex items-center gap-2 font-display text-xl font-extrabold tracking-tight">
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-neon-cyan to-neon-magenta text-lg shadow-lg shadow-neon-cyan/30">⚡</span>
                <span class="neon-gradient-text">Tourney</span>
            </a>
            <nav class="ml-2 hidden items-center gap-1 text-sm font-semibold text-slate-400 sm:flex">
                <a href="{{ route('tournaments.index') }}" class="rounded-lg px-3 py-2 text-slate-300 transition hover:bg-white/5 hover:text-white">Tournaments</a>
            </nav>
            <div class="ml-auto flex items-center gap-2">
                @if(session('admin_authed'))
                    <a href="{{ route('admin.tournaments.index') }}" class="touch inline-flex items-center rounded-xl bg-gradient-to-br from-neon-cyan to-neon-magenta px-4 text-sm font-bold text-[#05060f] shadow-lg shadow-neon-cyan/30 transition hover:opacity-95">Admin</a>
                    <form method="POST" action="{{ route('admin.logout') }}">@csrf
                        <button class="touch inline-flex items-center rounded-xl px-3 text-sm font-semibold text-slate-400 transition hover:text-white">Logout</button>
                    </form>
                @else
                    <a href="{{ route('admin.tournaments.index') }}?token={{ config('app.admin_token') }}" class="touch inline-flex items-center rounded-xl border border-neon-cyan/50 bg-neon-cyan/5 px-4 text-sm font-semibold text-neon-cyan transition hover:bg-neon-cyan/10">Admin Login</a>
                @endif
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-8">
        @if(session('ok'))
            <div class="mb-5 rounded-2xl border border-neon-cyan/40 bg-neon-cyan/10 px-4 py-3 text-sm font-semibold text-cyan-200 shadow-[0_0_20px_rgba(34,224,255,0.15)]">
                ✓ {{ session('ok') }}
            </div>
        @endif
        @yield('content')
    </main>

    <footer class="mx-auto max-w-6xl px-4 py-10 text-center text-xs text-slate-500">
        Built with Laravel + Tailwind · Dark Neon Cyber-sports
    </footer>
</body>
</html>
