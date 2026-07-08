@extends('layouts.app')

@section('content')
<div class="mx-auto mt-10 max-w-md">
    <div class="glass rounded-3xl border border-white/10 p-8 shadow-2xl">
        <div class="text-center">
            <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-neon-cyan to-neon-magenta text-2xl shadow-lg shadow-neon-cyan/30">⚡</div>
            <h1 class="neon-title text-2xl font-extrabold tracking-tight text-white">Admin Login</h1>
            <p class="mt-1 text-sm text-slate-400">Masuk untuk kelola tournament</p>
        </div>

        @if($errors->any())
            <div class="mt-5 rounded-xl border border-rose-400/40 bg-rose-500/10 px-4 py-3 text-sm font-semibold text-rose-200">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('admin.authenticate') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label class="text-xs font-semibold uppercase text-slate-400">Username</label>
                <input name="username" value="{{ old('username') }}" required autofocus
                    class="field touch mt-1 w-full rounded-xl px-3 py-3 text-base">
            </div>
            <div>
                <label class="text-xs font-semibold uppercase text-slate-400">Password</label>
                <input name="password" type="password" required
                    class="field touch mt-1 w-full rounded-xl px-3 py-3 text-base">
            </div>
            <button class="neon-btn touch w-full rounded-xl py-3 font-bold transition hover:opacity-95">Login</button>
        </form>

        <a href="{{ route('tournaments.index') }}" class="mt-4 block text-center text-sm text-slate-500 transition hover:text-slate-300">← Back to public site</a>
    </div>
</div>
@endsection
