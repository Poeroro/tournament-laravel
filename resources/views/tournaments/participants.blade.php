@extends('layouts.app')

@section('content')
<div class="flex items-center justify-between">
    <div>
        <a href="{{ route('tournaments.show', $tournament) }}" class="text-sm font-semibold text-slate-400 transition hover:text-white">← {{ $tournament->name }}</a>
        <h1 class="neon-title mt-1 text-2xl font-extrabold tracking-tight text-white">Participants</h1>
    </div>
    <span class="rounded-full border border-neon-cyan/40 bg-neon-cyan/10 px-3 py-1 text-xs font-bold text-neon-cyan">{{ $participants->count() }} entrants</span>
</div>

@if($groups->isNotEmpty())
    <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach($groups as $grp => $ps)
            <div class="glass rounded-2xl border border-white/10 p-4 shadow">
                <p class="mb-3 font-semibold text-slate-200">Group {{ chr(64+$grp) }}</p>
                <div class="space-y-2">
                    @foreach($ps->sortBy('seed') as $p)
                        <div class="flex items-center justify-between rounded-lg bg-white/5 px-3 py-2">
                            <span class="font-medium text-slate-100">{{ $p->name }}</span>
                            <span class="text-xs text-slate-500">seed #{{ $p->seed }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
@else
    <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($participants->sortBy('seed') as $p)
            <div class="glass flex items-center justify-between rounded-2xl border border-white/10 px-4 py-3 shadow-sm">
                <span class="font-semibold text-slate-100">{{ $p->name }}</span>
                @if($p->status !== 'approved')
                    <span class="rounded-full border border-amber-300/40 bg-amber-400/10 px-2 py-0.5 text-xs font-semibold capitalize text-amber-200">{{ $p->status }}</span>
                @endif
            </div>
        @endforeach
    </div>
@endif
@endsection
