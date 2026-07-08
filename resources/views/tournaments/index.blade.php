@extends('layouts.app')

@section('content')
<div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h1 class="neon-title text-3xl font-extrabold tracking-tight text-white sm:text-4xl">Tournaments</h1>
        <p class="mt-1 text-slate-400">Browse live brackets, standings & results.</p>
    </div>
    @if(session('admin_authed'))
        <a href="{{ route('admin.tournaments.index') }}" class="touch neon-btn inline-flex items-center justify-center rounded-xl px-5 py-3 text-sm font-bold transition hover:opacity-95">+ New Tournament</a>
    @endif
</div>

@if($tournaments->isEmpty())
    <div class="glass mt-10 rounded-3xl border border-dashed border-white/15 p-12 text-center">
        <div class="text-5xl">🏟️</div>
        <p class="mt-3 font-semibold text-slate-300">No tournaments yet.</p>
        @if(session('admin_authed'))
            <a href="{{ route('admin.tournaments.index') }}" class="neon-btn mt-4 inline-flex rounded-xl px-4 py-2 text-sm font-semibold text-[#05060f]">Create one</a>
        @endif
    </div>
@else
    <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($tournaments as $t)
            @php
                $tc = $t->matches()->count();
                $cc = $t->matches()->where('status','completed')->count();
                $pct = $tc ? round($cc/$tc*100) : 0;
            @endphp
            <a href="{{ route('tournaments.show', $t) }}" class="neon-card group rounded-3xl p-5 shadow-lg">
                <div class="flex items-center justify-between">
                    <span class="rounded-full border border-neon-magenta/40 bg-neon-magenta/10 px-3 py-1 text-xs font-bold uppercase tracking-wide text-neon-magenta">{{ $t->typeLabel() }}</span>
                    <span class="rounded-full border border-white/10 bg-white/5 px-3 py-1 text-xs font-semibold text-slate-400">{{ ucfirst($t->status) }}</span>
                </div>
                <h3 class="neon-title mt-4 text-xl font-bold text-white transition group-hover:text-neon-cyan">{{ $t->name }}</h3>
                <p class="mt-1 line-clamp-2 text-sm text-slate-400">{{ $t->description ?? 'No description' }}</p>
                <div class="mt-5 flex items-center gap-4 text-sm text-slate-400">
                    <span class="inline-flex items-center gap-1">👥 {{ $t->current_participants ?? $t->participants()->count() }}</span>
                    <span class="inline-flex items-center gap-1">🎮 {{ $t->formatLabel() }}</span>
                </div>
                <div class="mt-4">
                    <div class="h-2 w-full overflow-hidden rounded-full bg-white/10">
                        <div class="h-full rounded-full bg-gradient-to-r from-neon-cyan to-neon-magenta shadow-[0_0_10px_rgba(34,224,255,0.5)]" style="width:{{ $pct }}%"></div>
                    </div>
                    <p class="mt-1 text-right text-xs font-semibold text-slate-500">{{ $cc }}/{{ $tc }} matches</p>
                </div>
            </a>
        @endforeach
    </div>
@endif
@endsection
