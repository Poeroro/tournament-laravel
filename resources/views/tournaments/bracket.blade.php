@extends('layouts.app')

@section('content')
<div class="flex items-center justify-between">
    <div>
        <a href="{{ route('tournaments.show', $tournament) }}" class="text-sm font-semibold text-slate-400 transition hover:text-white">← {{ $tournament->name }}</a>
        <h1 class="neon-title mt-1 text-2xl font-extrabold tracking-tight text-white">Bracket</h1>
    </div>
    <span class="rounded-full border border-neon-magenta/40 bg-neon-magenta/10 px-3 py-1 text-xs font-bold uppercase text-neon-magenta">{{ $tournament->typeLabel() }}</span>
</div>

@php
    $order = ['winner' => 'Winner Bracket', 'loser' => 'Loser Bracket', 'grand_final' => 'Grand Final', 'main' => 'Playoff', 'swiss' => 'Swiss Rounds'];
    $present = array_intersect_key($order, $byRound);
@endphp

@if(isset($byRound['group']))
    <h2 class="neon-title mt-8 text-lg font-bold text-white">Group Stage</h2>
    <div class="mt-3 grid gap-5 md:grid-cols-2 xl:grid-cols-3">
        @foreach($byRound['group'] as $grp => $roundsInGrp)
            @foreach($roundsInGrp as $rNum => $gms)
                <div class="glass rounded-2xl border border-white/10 p-4 shadow">
                    <p class="mb-3 font-semibold text-slate-200">Group {{ chr(64+$grp) }} · Round {{ $rNum }}</p>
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
    <h2 class="neon-title mt-8 text-lg font-bold text-white">{{ $label }}</h2>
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
    <div class="glass mt-10 rounded-3xl border border-dashed border-white/15 p-12 text-center text-slate-400">
        Bracket not generated yet.
        @if(session('admin_authed'))
            <div class="mt-3"><a href="{{ route('admin.tournaments.show', $tournament) }}" class="neon-btn rounded-xl px-4 py-2 text-sm font-semibold text-[#05060f]">Generate in Admin</a></div>
        @endif
    </div>
@endif
@endsection
