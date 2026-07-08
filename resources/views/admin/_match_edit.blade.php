@php
    $disabled = !$m->player1_name || !$m->player2_name;
@endphp
<form method="POST" action="{{ route('admin.matches.update', $m) }}" class="rounded-xl border border-slate-200 bg-slate-50/60 p-3 {{ $m->status==='completed' ? 'ring-1 ring-emerald-200' : '' }}">
    @csrf
    <div class="flex items-center justify-between text-sm">
        <span class="truncate font-semibold text-slate-700">{{ $m->player1_name ?? 'TBD' }}</span>
        <input name="score1" type="number" min="0" value="{{ $m->score1 ?? 0 }}" {{ $disabled ? 'disabled' : '' }}
            class="touch w-12 rounded-lg border border-slate-300 bg-white px-1 py-1 text-center text-sm font-bold tabular-nums">
    </div>
    <div class="my-1 h-px bg-slate-200"></div>
    <div class="flex items-center justify-between text-sm">
        <span class="truncate font-semibold text-slate-700">{{ $m->player2_name ?? 'TBD' }}</span>
        <input name="score2" type="number" min="0" value="{{ $m->score2 ?? 0 }}" {{ $disabled ? 'disabled' : '' }}
            class="touch w-12 rounded-lg border border-slate-300 bg-white px-1 py-1 text-center text-sm font-bold tabular-nums">
    </div>

    @if(!$disabled)
        <div class="mt-2 flex flex-wrap items-center gap-2">
            <select name="winner_id" class="touch rounded-lg border border-slate-300 bg-white px-2 py-1 text-xs">
                <option value="">Winner…</option>
                <option value="{{ $m->player1_id }}" {{ $m->winner_id==$m->player1_id?'selected':'' }}>{{ $m->player1_name }}</option>
                <option value="{{ $m->player2_id }}" {{ $m->winner_id==$m->player2_id?'selected':'' }}>{{ $m->player2_name }}</option>
            </select>
            <select name="status" class="touch rounded-lg border border-slate-300 bg-white px-2 py-1 text-xs">
                @foreach(['pending','scheduled','in_progress','completed','walkover','cancelled'] as $s)
                    <option value="{{ $s }}" {{ $m->status===$s?'selected':'' }}>{{ ucfirst(str_replace('_',' ',$s)) }}</option>
                @endforeach
            </select>
            <button class="touch ml-auto rounded-lg bg-emerald-600 px-3 py-1 text-xs font-bold text-white hover:bg-emerald-700">Save</button>
        </div>
    @else
        <p class="mt-2 text-center text-[10px] font-semibold uppercase tracking-wide text-slate-300">awaiting players</p>
    @endif
</form>
