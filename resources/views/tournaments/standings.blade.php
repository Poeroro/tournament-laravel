@extends('layouts.app')

@section('content')
<div class="flex items-center justify-between">
    <div>
        <a href="{{ route('tournaments.show', $tournament) }}" class="text-sm font-semibold text-slate-500 hover:text-slate-800">← {{ $tournament->name }}</a>
        <h1 class="mt-1 font-display text-2xl font-extrabold tracking-tight text-slate-900">Standings</h1>
    </div>
</div>

@if($tournament->type === 'single_elimination' || $tournament->type === 'double_elimination')
    <p class="mt-4 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
        Standings are best shown via the <a href="{{ route('tournaments.bracket', $tournament) }}" class="font-bold underline">bracket</a> for elimination formats. Final placement is determined by bracket results.
    </p>
@endif

@if(empty($standings) || collect($standings)->every(fn($r)=>$r['played']===0))
    <p class="mt-8 text-slate-400">No results recorded yet.</p>
@else
    {{-- Desktop table --}}
    <div class="mt-6 hidden overflow-hidden rounded-2xl border border-white/70 bg-white/80 shadow sm:block">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-400">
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
                    <tr class="border-t border-slate-100 {{ $i < 3 ? 'bg-emerald-50/40' : '' }}">
                        <td class="px-4 py-3 font-bold text-slate-400">{{ $i + 1 }}</td>
                        <td class="px-4 py-3 font-semibold text-slate-800">{{ $r['participant']->name }}</td>
                        <td class="px-4 py-3 text-center text-slate-500">{{ $r['played'] }}</td>
                        <td class="px-4 py-3 text-center font-semibold text-emerald-700">{{ $r['won'] }}</td>
                        <td class="px-4 py-3 text-center text-slate-500">{{ $r['lost'] }}</td>
                        <td class="px-4 py-3 text-center text-slate-500">{{ $r['drawn'] }}</td>
                        <td class="px-4 py-3 text-center text-slate-500">{{ $r['score_for'] }}</td>
                        <td class="px-4 py-3 text-center text-slate-500">{{ $r['score_against'] }}</td>
                        <td class="px-4 py-3 text-center font-display text-lg font-extrabold text-violet-700">{{ $r['points'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Mobile cards --}}
    <div class="mt-4 space-y-2 sm:hidden">
        @foreach($standings as $i => $r)
            <div class="flex items-center justify-between rounded-2xl border border-white/70 bg-white/80 p-4 shadow-sm">
                <div class="flex items-center gap-3">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-900 text-sm font-bold text-white">{{ $i + 1 }}</span>
                    <span class="font-semibold text-slate-800">{{ $r['participant']->name }}</span>
                </div>
                <div class="text-right text-xs text-slate-500">
                    <span class="font-display text-base font-extrabold text-violet-700">{{ $r['points'] }}</span> pts
                    <span class="ml-2 text-slate-400">{{ $r['won'] }}W {{ $r['lost'] }}L</span>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection
