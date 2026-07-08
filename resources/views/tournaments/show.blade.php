@extends('layouts.app')

@section('content')
@php
    $champion = null;
    if ($completed === $totalMatches && $totalMatches > 0) {
        $final = $matches->whereNull('next_match_id')->where('bracket_type','!=','group')->first();
        if ($final && $final->winner_id) {
            $champion = $final->winnerName();
        }
    }
@endphp

<div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <a href="{{ route('tournaments.index') }}" class="text-sm font-semibold text-slate-400 transition hover:text-white">← Tournaments</a>
        <div class="mt-1 flex flex-wrap items-center gap-2">
            <span class="rounded-full border border-neon-magenta/40 bg-neon-magenta/10 px-3 py-1 text-xs font-bold uppercase tracking-wide text-neon-magenta">{{ $tournament->typeLabel() }}</span>
            <span class="rounded-full border border-white/10 bg-white/5 px-3 py-1 text-xs font-semibold text-slate-400">{{ $tournament->statusLabel() }}</span>
            <span class="rounded-full border border-neon-cyan/40 bg-neon-cyan/10 px-3 py-1 text-xs font-semibold text-neon-cyan">{{ $tournament->formatLabel() }}</span>
        </div>
        <h1 class="neon-title mt-2 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">{{ $tournament->name }}</h1>
    </div>
</div>

@if($champion)
    <div class="mt-6 rounded-3xl border border-amber-300/40 bg-gradient-to-r from-amber-400/10 to-yellow-300/10 p-6 text-center shadow-[0_0_30px_rgba(251,191,36,0.25)]">
        <div class="text-4xl">👑</div>
        <p class="mt-1 text-sm font-semibold uppercase tracking-wide text-amber-300">Champion</p>
        <p class="neon-title text-2xl font-extrabold text-amber-200">{{ $champion }}</p>
    </div>
@endif

@if($tournament->description)
    <p class="mt-5 max-w-3xl text-slate-300">{{ $tournament->description }}</p>
@endif

<div class="mt-5 flex flex-wrap gap-2">
    <a href="{{ route('tournaments.bracket', $tournament) }}" class="touch neon-btn inline-flex items-center rounded-xl px-5 py-3 text-sm font-bold transition hover:opacity-95">🥊 Bracket</a>
    <a href="{{ route('tournaments.standings', $tournament) }}" class="touch neon-btn-ghost inline-flex items-center rounded-xl px-5 py-3 text-sm font-bold">📊 Standings</a>
    <a href="{{ route('tournaments.participants', $tournament) }}" class="touch neon-btn-ghost inline-flex items-center rounded-xl px-5 py-3 text-sm font-bold">👥 Participants ({{ $participants->count() }})</a>
</div>

<div class="mt-8 grid gap-4 sm:grid-cols-3">
    <div class="glass rounded-2xl border border-white/10 p-5 shadow">
        <p class="text-xs font-semibold uppercase text-slate-400">Progress</p>
        <p class="neon-title mt-1 text-2xl font-bold text-white">{{ $completed }}<span class="text-slate-500 text-lg">/{{ $totalMatches }}</span></p>
        <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-white/10">
            <div class="h-full rounded-full bg-gradient-to-r from-neon-cyan to-neon-magenta shadow-[0_0_10px_rgba(34,224,255,0.5)]" style="width:{{ $totalMatches ? round($completed/$totalMatches*100) : 0 }}%"></div>
        </div>
    </div>
    <div class="glass rounded-2xl border border-white/10 p-5 shadow">
        <p class="text-xs font-semibold uppercase text-slate-400">Participants</p>
        <p class="neon-title mt-1 text-2xl font-bold text-white">{{ $participants->count() }}</p>
        <p class="mt-1 text-sm text-slate-500">max {{ $tournament->max_participants }}</p>
    </div>
    <div class="glass rounded-2xl border border-white/10 p-5 shadow">
        <p class="text-xs font-semibold uppercase text-slate-400">Venue</p>
        <p class="neon-title mt-1 text-lg font-bold text-white">{{ $tournament->venue ?? 'TBD' }}</p>
        @if($tournament->start_date)
            <p class="mt-1 text-sm text-slate-500">{{ $tournament->start_date->format('M j, Y') }}</p>
        @endif
    </div>
</div>

<h2 class="neon-title mt-10 text-xl font-bold text-white">Latest Results</h2>
<div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
    @forelse($matches->where('status','completed')->sortByDesc('updated_at')->take(6) as $m)
        <div class="glass rounded-2xl border border-white/10 p-4 shadow-sm">
            <p class="mb-2 text-xs font-semibold text-slate-400">{{ $m->round_name ?? ('Round '.$m->round) }}</p>
            <div class="flex items-center justify-between gap-2">
                <span class="truncate {{ $m->winner_id == $m->player1_id ? 'font-bold text-neon-cyan' : 'text-slate-400' }}">{{ $m->player1_name ?? 'TBD' }}</span>
                <span class="rounded-md bg-white/10 px-2 py-0.5 text-xs font-bold text-slate-200">{{ $m->score1 }}-{{ $m->score2 }}</span>
            </div>
            <div class="mt-1 flex items-center justify-between gap-2">
                <span class="truncate {{ $m->winner_id == $m->player2_id ? 'font-bold text-neon-cyan' : 'text-slate-400' }}">{{ $m->player2_name ?? 'TBD' }}</span>
            </div>
        </div>
    @empty
        <p class="text-slate-400">No results yet.</p>
    @endforelse
</div>
@endsection
