@extends('layouts.app')

@section('content')
<div class="flex items-center justify-between">
    <div>
        <a href="{{ route('tournaments.index') }}" class="text-sm font-semibold text-slate-400 transition hover:text-white">← Public site</a>
        <h1 class="neon-title mt-1 text-2xl font-extrabold tracking-tight text-white">Admin · Tournaments</h1>
    </div>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-5">
    {{-- Create form --}}
    <form method="POST" action="{{ route('admin.tournaments.store') }}" class="glass rounded-3xl border border-white/10 p-6 shadow-xl lg:col-span-2">
        @csrf
        <h2 class="neon-title text-lg font-bold text-white">New Tournament</h2>
        <div class="mt-4 space-y-4">
            <div>
                <label class="text-xs font-semibold uppercase text-slate-400">Name</label>
                <input name="name" required class="field touch mt-1 w-full rounded-xl px-3 py-2 text-base">
            </div>
            <div>
                <label class="text-xs font-semibold uppercase text-slate-400">Description</label>
                <textarea name="description" rows="2" class="field touch mt-1 w-full rounded-xl px-3 py-2 text-base"></textarea>
            </div>
            <div>
                <label class="text-xs font-semibold uppercase text-slate-400">Format type</label>
                <select name="type" id="typeSel" required class="field touch mt-1 w-full rounded-xl px-3 py-2 text-base">
                    <option value="single_elimination">Single Elimination</option>
                    <option value="double_elimination">Double Elimination</option>
                    <option value="round_robin">Round Robin</option>
                    <option value="swiss">Swiss</option>
                    <option value="group_playoff">Group + Playoff</option>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="text-xs font-semibold uppercase text-slate-400">Match format</label>
                    <select name="format" class="field touch mt-1 w-full rounded-xl px-3 py-2 text-base">
                        <option value="bo1">Best of 1</option>
                        <option value="bo3">Best of 3</option>
                        <option value="bo5">Best of 5</option>
                    </select>
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase text-slate-400">Max players</label>
                    <input name="max_participants" type="number" value="16" min="2" class="field touch mt-1 w-full rounded-xl px-3 py-2 text-base">
                </div>
            </div>
            <div id="groupFields" class="hidden grid-cols-2 gap-3" style="display:none">
                <div>
                    <label class="text-xs font-semibold uppercase text-slate-400">Groups</label>
                    <input name="group_count" type="number" value="2" min="2" class="field touch mt-1 w-full rounded-xl px-3 py-2 text-base">
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase text-slate-400">Advance / group</label>
                    <input name="advancing_per_group" type="number" value="1" min="1" class="field touch mt-1 w-full rounded-xl px-3 py-2 text-base">
                </div>
            </div>
            <div id="swissField" class="hidden" style="display:none">
                <label class="text-xs font-semibold uppercase text-slate-400">Swiss rounds</label>
                <input name="swiss_rounds" type="number" value="5" min="1" class="field touch mt-1 w-full rounded-xl px-3 py-2 text-base">
            </div>
            <div>
                <label class="text-xs font-semibold uppercase text-slate-400">Venue</label>
                <input name="venue" class="field touch mt-1 w-full rounded-xl px-3 py-2 text-base">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="text-xs font-semibold uppercase text-slate-400">Start</label><input name="start_date" type="date" class="field touch mt-1 w-full rounded-xl px-3 py-2 text-base"></div>
                <div><label class="text-xs font-semibold uppercase text-slate-400">End</label><input name="end_date" type="date" class="field touch mt-1 w-full rounded-xl px-3 py-2 text-base"></div>
            </div>
        </div>
        <button class="neon-btn touch mt-6 w-full rounded-xl py-3 font-bold transition hover:opacity-95">Create Tournament</button>
    </form>

    {{-- List --}}
    <div class="lg:col-span-3">
        <h2 class="neon-title text-lg font-bold text-white">All Tournaments</h2>
        <div class="mt-4 space-y-3">
            @foreach($tournaments as $t)
                <div class="glass flex items-center justify-between rounded-2xl border border-white/10 p-4 shadow-sm">
                    <div>
                        <p class="font-semibold text-white">{{ $t->name }}</p>
                        <p class="text-xs text-slate-500">{{ $t->typeLabel() }} · {{ $t->statusLabel() }} · {{ $t->participants()->count() }} players</p>
                    </div>
                    <div class="flex gap-2">
                        <a href="{{ route('tournaments.show', $t) }}" class="touch neon-btn-ghost inline-flex items-center rounded-lg px-3 text-sm font-semibold">View</a>
                        <a href="{{ route('admin.tournaments.show', $t) }}" class="neon-btn touch inline-flex items-center rounded-lg px-3 text-sm font-bold">Manage</a>
                    </div>
                </div>
            @endforeach
            @if($tournaments->isEmpty())
                <p class="text-slate-400">No tournaments.</p>
            @endif
        </div>
    </div>
</div>

<script>
    const sel = document.getElementById('typeSel');
    const gf = document.getElementById('groupFields');
    const sf = document.getElementById('swissField');
    function toggle() {
        gf.style.display = sel.value === 'group_playoff' ? 'grid' : 'none';
        sf.style.display = sel.value === 'swiss' ? 'block' : 'none';
    }
    sel.addEventListener('change', toggle);
    toggle();
</script>
@endsection
