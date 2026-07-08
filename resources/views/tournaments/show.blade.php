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
        <a href="{{ route('tournaments.index') }}" class="text-sm font-semibold text-slate-500 hover:text-slate-800">← Tournaments</a>
        <div class="mt-1 flex flex-wrap items-center gap-2">
            <span class="rounded-full bg-violet-100 px-3 py-1 text-xs font-bold uppercase tracking-wide text-violet-700">{{ $tournament->typeLabel() }}</span>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">{{ $tournament->statusLabel() }}</span>
            <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">{{ $tournament->formatLabel() }}</span>
        </div>
        <h1 class="mt-2 font-display text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">{{ $tournament->name }}</h1>
    </div>
</div>

@if($champion)
    <div class="mt-6 rounded-3xl border border-amber-200 bg-gradient-to-r from-amber-50 to-yellow-50 p-6 text-center shadow-lg">
        <div class="text-4xl">👑</div>
        <p class="mt-1 text-sm font-semibold uppercase tracking-wide text-amber-700">Champion</p>
        <p class="font-display text-2xl font-extrabold text-amber-900">{{ $champion }}</p>
    </div>
@endif

@if($tournament->description)
    <p class="mt-5 max-w-3xl text-slate-600">{{ $tournament->description }}</p>
@endif

<div class="mt-5 flex flex-wrap gap-2">
    <a href="{{ route('tournaments.bracket', $tournament) }}" class="touch inline-flex items-center rounded-xl bg-gradient-to-br from-emerald-500 to-violet-500 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-emerald-500/30 hover:opacity-95 transition">🥊 Bracket</a>
    <a href="{{ route('tournaments.standings', $tournament) }}" class="touch inline-flex items-center rounded-xl border border-slate-300 bg-white/70 px-5 py-3 text-sm font-bold text-slate-700 hover:bg-white transition">📊 Standings</a>
    <a href="{{ route('tournaments.participants', $tournament) }}" class="touch inline-flex items-center rounded-xl border border-slate-300 bg-white/70 px-5 py-3 text-sm font-bold text-slate-700 hover:bg-white transition">👥 Participants ({{ $participants->count() }})</a>
</div>

<div class="mt-8 grid gap-4 sm:grid-cols-3">
    <div class="rounded-2xl border border-white/70 bg-white/80 p-5 shadow">
        <p class="text-xs font-semibold uppercase text-slate-400">Progress</p>
        <p class="mt-1 font-display text-2xl font-bold">{{ $completed }}<span class="text-slate-400 text-lg">/{{ $totalMatches }}</span></p>
        <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-slate-100">
            <div class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-violet-500" style="width:{{ $totalMatches ? round($completed/$totalMatches*100) : 0 }}%"></div>
        </div>
    </div>
    <div class="rounded-2xl border border-white/70 bg-white/80 p-5 shadow">
        <p class="text-xs font-semibold uppercase text-slate-400">Participants</p>
        <p class="mt-1 font-display text-2xl font-bold">{{ $participants->count() }}</p>
        <p class="mt-1 text-sm text-slate-400">max {{ $tournament->max_participants }}</p>
    </div>
    <div class="rounded-2xl border border-white/70 bg-white/80 p-5 shadow">
        <p class="text-xs font-semibold uppercase text-slate-400">Venue</p>
        <p class="mt-1 font-display text-lg font-bold">{{ $tournament->venue ?? 'TBD' }}</p>
        @if($tournament->start_date)
            <p class="mt-1 text-sm text-slate-400">{{ $tournament->start_date->format('M j, Y') }}</p>
        @endif
    </div>
</div>

<h2 class="mt-10 font-display text-xl font-bold text-slate-900">Latest Results</h2>
<div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
    @forelse($matches->where('status','completed')->sortByDesc('updated_at')->take(6) as $m)
        <div class="rounded-2xl border border-white/70 bg-white/80 p-4 shadow-sm">
            <p class="mb-2 text-xs font-semibold text-slate-400">{{ $m->round_name ?? ('Round '.$m->round) }}</p>
            <div class="flex items-center justify-between gap-2">
                <span class="truncate {{ $m->winner_id == $m->player1_id ? 'font-bold text-emerald-700' : 'text-slate-500' }}">{{ $m->player1_name ?? 'TBD' }}</span>
                <span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-bold">{{ $m->score1 }}-{{ $m->score2 }}</span>
            </div>
            <div class="mt-1 flex items-center justify-between gap-2">
                <span class="truncate {{ $m->winner_id == $m->player2_id ? 'font-bold text-emerald-700' : 'text-slate-500' }}">{{ $m->player2_name ?? 'TBD' }}</span>
            </div>
        </div>
    @empty
        <p class="text-slate-400">No results yet.</p>
    @endforelse
</div>
@endsection
