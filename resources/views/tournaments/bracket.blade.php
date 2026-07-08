@extends('layouts.app')

@section('content')
<div class="flex items-center justify-between">
    <div>
        <a href="{{ route('tournaments.show', $tournament) }}" class="text-sm font-semibold text-slate-500 hover:text-slate-800">← {{ $tournament->name }}</a>
        <h1 class="mt-1 font-display text-2xl font-extrabold tracking-tight text-slate-900">Bracket</h1>
    </div>
    <span class="rounded-full bg-violet-100 px-3 py-1 text-xs font-bold uppercase text-violet-700">{{ $tournament->typeLabel() }}</span>
</div>

@php
    $order = ['winner' => 'Winner Bracket', 'loser' => 'Loser Bracket', 'grand_final' => 'Grand Final', 'main' => 'Playoff', 'swiss' => 'Swiss Rounds'];
    $present = array_intersect_key($order, $byRound);
@endphp

@if(isset($byRound['group']))
    <h2 class="mt-8 font-display text-lg font-bold text-slate-900">Group Stage</h2>
    <div class="mt-3 grid gap-5 md:grid-cols-2 xl:grid-cols-3">
        @foreach($byRound['group'] as $grp => $roundsInGrp)
            @foreach($roundsInGrp as $rNum => $gms)
                <div class="rounded-2xl border border-white/70 bg-white/80 p-4 shadow">
                    <p class="mb-3 font-semibold text-slate-700">Group {{ chr(64+$grp) }} · Round {{ $rNum }}</p>
                    <div class="space-y-2">
                        @foreach($gms as $m)
                            @include('tournaments._match_card', ['m' => $m])
                        @endforeach
                    </div>
                </div>
            @endforeach
        @endforeach
    </div>
@endif

@foreach($present as $bt => $label)
    <h2 class="mt-8 font-display text-lg font-bold text-slate-900">{{ $label }}</h2>
    <div class="mt-3 -mx-4 overflow-x-auto px-4 pb-4">
        <div class="flex gap-4" style="min-width: max-content">
            @foreach($byRound[$bt] as $rNum => $rms)
                <div class="flex flex-col justify-around gap-4">
                    <p class="text-center text-xs font-bold uppercase tracking-wide text-slate-400">
                        {{ $rounds->where('bracket_type',$bt)->where('round_number',$rNum)->first()->name ?? ('Round '.$rNum) }}
                    </p>
                    @foreach($rms as $m)
                        @include('tournaments._match_card', ['m' => $m])
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>
@endforeach

@if(empty($present) && !isset($byRound['group']))
    <div class="mt-10 rounded-3xl border border-dashed border-slate-300 bg-white/60 p-12 text-center text-slate-500">
        Bracket not generated yet.
        @if(session('admin_authed'))
            <div class="mt-3"><a href="{{ route('admin.tournaments.show', $tournament) }}" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Generate in Admin</a></div>
        @endif
    </div>
@endif
@endsection
