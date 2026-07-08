@php
    $disabled = !$m->player1_name || !$m->player2_name;
@endphp
<form method="POST" action="{{ route('admin.matches.update', $m) }}" class="glass rounded-xl border border-white/10 p-3 {{ $m->status==='completed' ? 'ring-1 ring-neon-cyan/50' : '' }}">
    @csrf
    <div class="flex items-center justify-between text-sm">
        <span class="truncate font-semibold text-slate-100">{{ $m->player1_name ?? 'TBD' }}</span>
        <input name="score1" type="number" min="0" value="{{ $m->score1 ?? 0 }}" {{ $disabled ? 'disabled' : '' }}
            class="field touch w-12 rounded-lg px-1 py-1 text-center text-sm font-bold tabular-nums">
    </div>
    <div class="my-1 h-px bg-white/10"></div>
    <div class="flex items-center justify-between text-sm">
        <span class="truncate font-semibold text-slate-100">{{ $m->player2_name ?? 'TBD' }}</span>
        <input name="score2" type="number" min="0" value="{{ $m->score2 ?? 0 }}" {{ $disabled ? 'disabled' : '' }}
            class="field touch w-12 rounded-lg px-1 py-1 text-center text-sm font-bold tabular-nums">
    </div>

    @if(!$disabled)
        <div class="mt-2 flex flex-wrap items-center gap-2">
            <select name="winner_id" class="field touch rounded-lg px-2 py-1 text-xs">
                <option value="">Winner…</option>
                <option value="{{ $m->player1_id }}" {{ $m->winner_id==$m->player1_id?'selected':'' }}>{{ $m->player1_name }}</option>
                <option value="{{ $m->player2_id }}" {{ $m->winner_id==$m->player2_id?'selected':'' }}>{{ $m->player2_name }}</option>
            </select>
            <select name="status" class="field touch rounded-lg px-2 py-1 text-xs">
                @foreach(['pending','scheduled','in_progress','completed','walkover','cancelled'] as $s)
                    <option value="{{ $s }}" {{ $m->status===$s?'selected':'' }}>{{ ucfirst(str_replace('_',' ',$s)) }}</option>
                @endforeach
            </select>
            <button class="neon-btn touch ml-auto rounded-lg px-3 py-1 text-xs font-bold transition hover:opacity-95">Save</button>
        </div>
    @else
        <p class="mt-2 text-center text-[10px] font-semibold uppercase tracking-wide text-slate-500">awaiting players</p>
    @endif
</form>
