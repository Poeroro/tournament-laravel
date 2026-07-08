@extends('layouts.app')

@section('content')
<div class="flex items-center justify-between">
    <div>
        <a href="{{ route('tournaments.show', $tournament) }}" class="text-sm font-semibold text-slate-400 transition hover:text-white">← {{ $tournament->name }}</a>
        <h1 class="neon-title mt-1 text-2xl font-extrabold tracking-tight text-white">Standings</h1>
    </div>
</div>

@if($tournament->type === 'single_elimination' || $tournament->type === 'double_elimination')
    <p class="glass mt-4 rounded-2xl border border-amber-300/40 bg-amber-400/10 px-4 py-3 text-sm text-amber-200">
        Standings are best shown via the <a href="{{ route('tournaments.bracket', $tournament) }}" class="font-bold text-amber-100 underline">bracket</a> for elimination formats. Final placement is determined by bracket results.
    </p>
@endif

@if(empty($standings) || collect($standings)->every(fn($r)=>$r['played']===0))
    <p class="mt-8 text-slate-400">No results recorded yet.</p>
@else
    {{-- Desktop table --}}
    <div class="glass mt-6 hidden overflow-hidden rounded-2xl border border-white/10 shadow sm:block">
        <table class="w-full text-sm">
            <thead class="bg-white/5 text-left text-xs uppercase tracking-wide text-slate-400">
                <tr>
                    <th class="px-4 py-3">#</th>
                    <th class="px-4 py-3">Player</th>
                    <th class="px-4 py-3 text-center">P</th>
                    <th class="px-4 py-3 text-center">W</th>
                    <th class="px-4 py-3 text-center">L</th>
                    <th class="px-4 py-3 text-center">D</th>
                    <th class="px-4 py-3 text-center">GF</th>
                    <th class="px-4 py-3 text-center">GA</th>
                    <th class="px-4 py-3 text-center">Pts</th>
                </tr>
            </thead>
            <tbody>
                @foreach($standings as $i => $r)
                    <tr class="border-t border-white/10 {{ $i < 3 ? 'bg-neon-cyan/5' : '' }}">
                        <td class="px-4 py-3 font-bold text-slate-500">{{ $i + 1 }}</td>
                        <td class="px-4 py-3 font-semibold text-slate-100">{{ $r['participant']->name }}</td>
                        <td class="px-4 py-3 text-center text-slate-400">{{ $r['played'] }}</td>
                        <td class="px-4 py-3 text-center font-semibold text-neon-cyan">{{ $r['won'] }}</td>
                        <td class="px-4 py-3 text-center text-slate-400">{{ $r['lost'] }}</td>
                        <td class="px-4 py-3 text-center text-slate-400">{{ $r['drawn'] }}</td>
                        <td class="px-4 py-3 text-center text-slate-400">{{ $r['score_for'] }}</td>
                        <td class="px-4 py-3 text-center text-slate-400">{{ $r['score_against'] }}</td>
                        <td class="px-4 py-3 text-center font-display text-lg font-extrabold text-neon-magenta">{{ $r['points'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Mobile cards --}}
    <div class="mt-4 space-y-2 sm:hidden">
        @foreach($standings as $i => $r)
            <div class="glass flex items-center justify-between rounded-2xl border border-white/10 p-4 shadow-sm">
                <div class="flex items-center gap-3">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-gradient-to-br from-neon-cyan to-neon-magenta text-sm font-bold text-[#05060f]">{{ $i + 1 }}</span>
                    <span class="font-semibold text-slate-100">{{ $r['participant']->name }}</span>
                </div>
                <div class="text-right text-xs text-slate-400">
                    <span class="font-display text-base font-extrabold text-neon-magenta">{{ $r['points'] }}</span> pts
                    <span class="ml-2 text-slate-500">{{ $r['won'] }}W {{ $r['lost'] }}L</span>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection
