@extends('layouts.app')

@section('content')
<div class="flex items-center justify-between">
    <div>
        <a href="{{ route('tournaments.show', $tournament) }}" class="text-sm font-semibold text-slate-500 hover:text-slate-800">← {{ $tournament->name }}</a>
        <h1 class="mt-1 font-display text-2xl font-extrabold tracking-tight text-slate-900">Participants</h1>
    </div>
    <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-700">{{ $participants->count() }} entrants</span>
</div>

@if($groups->isNotEmpty())
    <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach($groups as $grp => $ps)
            <div class="rounded-2xl border border-white/70 bg-white/80 p-4 shadow">
                <p class="mb-3 font-semibold text-slate-700">Group {{ chr(64+$grp) }}</p>
                <div class="space-y-2">
                    @foreach($ps->sortBy('seed') as $p)
                        <div class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2">
                            <span class="font-medium text-slate-800">{{ $p->name }}</span>
                            <span class="text-xs text-slate-400">seed #{{ $p->seed }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
@else
    <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($participants->sortBy('seed') as $p)
            <div class="flex items-center justify-between rounded-2xl border border-white/70 bg-white/80 px-4 py-3 shadow-sm">
                <span class="font-semibold text-slate-800">{{ $p->name }}</span>
                @if($p->status !== 'approved')
                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-700 capitalize">{{ $p->status }}</span>
                @endif
            </div>
        @endforeach
    </div>
@endif
@endsection
