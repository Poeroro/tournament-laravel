@php
    $p1win = $m->winner_id && $m->winner_id == $m->player1_id;
    $p2win = $m->winner_id && $m->winner_id == $m->player2_id;
    $done = $m->status === 'completed';
    $bye = $m->bye_slot !== null;
@endphp
<div class="w-56 shrink-0 rounded-xl border border-slate-200 bg-white p-2 shadow-sm transition hover:shadow-md
    {{ $done ? ($bye ? 'opacity-80 ring-1 ring-amber-200' : 'ring-1 ring-emerald-200') : '' }}">
    <div class="flex items-center justify-between gap-2 rounded-lg px-2 py-1 {{ $p1win ? 'bg-emerald-50 font-bold text-emerald-800' : ($done ? 'text-slate-400' : 'text-slate-700') }}">
        <span class="truncate text-sm">{{ $m->player1_name ?? 'TBD' }}</span>
        <span class="text-xs font-bold tabular-nums">{{ $m->score1 ?? '' }}</span>
    </div>
    <div class="my-0.5 h-px bg-slate-100"></div>
    <div class="flex items-center justify-between gap-2 rounded-lg px-2 py-1 {{ $p2win ? 'bg-emerald-50 font-bold text-emerald-800' : ($done ? 'text-slate-400' : 'text-slate-700') }}">
        <span class="truncate text-sm">{{ $m->player2_name ?? 'TBD' }}</span>
        <span class="text-xs font-bold tabular-nums">{{ $m->score2 ?? '' }}</span>
    </div>
    @if($bye)
        <p class="mt-1 text-center text-[10px] font-semibold uppercase tracking-wide text-amber-500">bye</p>
    @elseif(!$done && $m->player1_name && $m->player2_name)
        <p class="mt-1 text-center text-[10px] font-semibold uppercase tracking-wide text-slate-300">vs</p>
    @endif
</div>
