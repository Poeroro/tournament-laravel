@extends('layouts.app')

@section('content')
<div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h1 class="font-display text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">Tournaments</h1>
        <p class="mt-1 text-slate-500">Browse live brackets, standings & results.</p>
    </div>
    @if(session('admin_authed'))
        <a href="{{ route('admin.tournaments.index') }}" class="touch inline-flex items-center justify-center rounded-xl bg-gradient-to-br from-emerald-500 to-violet-500 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-emerald-500/30 hover:opacity-95 transition">+ New Tournament</a>
    @endif
</div>

@if($tournaments->isEmpty())
    <div class="mt-10 rounded-3xl border border-dashed border-slate-300 bg-white/60 p-12 text-center">
        <div class="text-5xl">🏟️</div>
        <p class="mt-3 font-semibold text-slate-600">No tournaments yet.</p>
        @if(session('admin_authed'))
            <a href="{{ route('admin.tournaments.index') }}" class="mt-4 inline-flex rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Create one</a>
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
            <a href="{{ route('tournaments.show', $t) }}" class="group rounded-3xl border border-white/70 bg-white/80 p-5 shadow-xl shadow-slate-200/50 backdrop-blur transition hover:-translate-y-1 hover:shadow-2xl">
                <div class="flex items-center justify-between">
                    <span class="rounded-full bg-violet-100 px-3 py-1 text-xs font-bold uppercase tracking-wide text-violet-700">{{ $t->typeLabel() }}</span>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">{{ ucfirst($t->status) }}</span>
                </div>
                <h3 class="mt-4 font-display text-xl font-bold text-slate-900 group-hover:text-emerald-600 transition">{{ $t->name }}</h3>
                <p class="mt-1 line-clamp-2 text-sm text-slate-500">{{ $t->description ?? 'No description' }}</p>
                <div class="mt-5 flex items-center gap-4 text-sm text-slate-500">
                    <span class="inline-flex items-center gap-1">👥 {{ $t->current_participants ?? $t->participants()->count() }}</span>
                    <span class="inline-flex items-center gap-1">🎮 {{ $t->formatLabel() }}</span>
                </div>
                <div class="mt-4">
                    <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-violet-500" style="width:{{ $pct }}%"></div>
                    </div>
                    <p class="mt-1 text-right text-xs font-semibold text-slate-400">{{ $cc }}/{{ $tc }} matches</p>
                </div>
            </a>
        @endforeach
    </div>
@endif
@endsection
