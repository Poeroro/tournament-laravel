@php
    $p1win = $m->winner_id && $m->winner_id == $m->player1_id;
    $p2win = $m->winner_id && $m->winner_id == $m->player2_id;
    $done = $m->status === 'completed';
    $bye = $m->bye_slot !== null;
@endphp
<div class="w-56 shrink-0 rounded-xl border border-white/10 bg-white/5 p-2 shadow-sm transition hover:border-neon-cyan/40
    {{ $done ? ($bye ? 'opacity-80 ring-1 ring-amber-300/40' : 'ring-1 ring-neon-cyan/50') : '' }}">
    <div class="flex items-center justify-between gap-2 rounded-lg px-2 py-1 {{ $p1win ? 'match-win font-bold' : ($done ? 'match-lose' : 'text-slate-200') }}">
        <span class="truncate text-sm">{{ $m->player1_name ?? 'TBD' }}</span>
        <span class="text-xs font-bold tabular-nums text-slate-300">{{ $m->score1 ?? '' }}</span>
    </div>
    <div class="my-0.5 h-px bg-white/10"></div>
    <div class="flex items-center justify-between gap-2 rounded-lg px-2 py-1 {{ $p2win ? 'match-win font-bold' : ($done ? 'match-lose' : 'text-slate-200') }}">
        <span class="truncate text-sm">{{ $m->player2_name ?? 'TBD' }}</span>
        <span class="text-xs font-bold tabular-nums text-slate-300">{{ $m->score2 ?? '' }}</span>
    </div>
    @if($bye)
        <p class="mt-1 text-center text-[10px] font-semibold uppercase tracking-wide text-amber-300">bye</p>
    @elseif(!$done && $m->player1_name && $m->player2_name)
        <p class="mt-1 text-center text-[10px] font-semibold uppercase tracking-wide text-slate-500">vs</p>
    @endif
</div>
