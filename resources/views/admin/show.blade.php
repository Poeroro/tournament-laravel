@extends('layouts.app')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
    <div>
        <a href="{{ route('admin.tournaments.index') }}" class="text-sm font-semibold text-slate-400 transition hover:text-white">← Admin</a>
        <h1 class="neon-title mt-1 text-2xl font-extrabold tracking-tight text-white">{{ $tournament->name }}</h1>
        <p class="text-xs text-slate-500">{{ $tournament->typeLabel() }} · {{ $tournament->formatLabel() }}</p>
    </div>
    <div class="flex gap-2">
        <a href="{{ route('tournaments.show', $tournament) }}" class="touch neon-btn-ghost inline-flex items-center rounded-xl px-4 text-sm font-semibold">Public view</a>
        <form method="POST" action="{{ route('admin.tournaments.destroy', $tournament) }}" onsubmit="return confirm('Delete this tournament?')">@csrf
            <button class="touch inline-flex items-center rounded-xl border border-rose-400/40 bg-rose-500/10 px-4 text-sm font-semibold text-rose-300 hover:bg-rose-500/20">Delete</button>
        </form>
    </div>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-3">
    {{-- Left: settings + participants --}}
    <div class="space-y-6 lg:col-span-1">
        <form method="POST" action="{{ route('admin.tournaments.update', $tournament) }}" class="glass rounded-3xl border border-white/10 p-5 shadow">
            @csrf
            <h2 class="neon-title text-lg font-bold text-white">Settings</h2>
            <div class="mt-3 space-y-3">
                <input name="name" value="{{ $tournament->name }}" class="field touch w-full rounded-xl px-3 py-2 text-base">
                <select name="status" class="field touch w-full rounded-xl px-3 py-2 text-base">
                    @foreach(['draft','registration','ongoing','completed','cancelled'] as $s)
                        <option value="{{ $s }}" {{ $tournament->status===$s?'selected':'' }}>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
                <select name="format" class="field touch w-full rounded-xl px-3 py-2 text-base">
                    @foreach(['bo1','bo3','bo5'] as $f)
                        <option value="{{ $f }}" {{ $tournament->format===$f?'selected':'' }}>{{ $tournament->formatLabels()[$f] }}</option>
                    @endforeach
                </select>
                <input name="venue" value="{{ $tournament->venue }}" placeholder="Venue" class="field touch w-full rounded-xl px-3 py-2 text-base">
                <textarea name="rules" rows="2" placeholder="Rules" class="field w-full rounded-xl px-3 py-2 text-base">{{ $tournament->rules }}</textarea>
            </div>
            <button class="neon-btn touch mt-4 w-full rounded-xl py-2.5 font-bold transition hover:opacity-95">Save settings</button>
        </form>

        <div class="glass rounded-3xl border border-white/10 p-5 shadow">
            <h2 class="neon-title text-lg font-bold text-white">Participants ({{ $participants->count() }})</h2>
            <form method="POST" action="{{ route('admin.tournaments.participants.store', $tournament) }}" class="mt-3 grid grid-cols-2 gap-2">
                @csrf
                <input name="name" placeholder="Name" required class="field touch col-span-2 rounded-xl px-3 py-2 text-base">
                <input name="seed" type="number" placeholder="Seed" class="field touch rounded-xl px-3 py-2 text-base">
                <select name="status" class="field touch rounded-xl px-2 py-2 text-base">
                    <option value="approved">Approved</option>
                    <option value="pending">Pending</option>
                    <option value="waitlisted">Waitlisted</option>
                    <option value="rejected">Rejected</option>
                </select>
                @if($tournament->type==='group_playoff')
                    <input name="group_number" type="number" placeholder="Group #" class="field touch col-span-2 rounded-xl px-3 py-2 text-base">
                @endif
                <button class="neon-btn touch col-span-2 rounded-xl py-2 font-bold transition hover:opacity-95">+ Add</button>
            </form>
            <div class="mt-4 max-h-72 space-y-2 overflow-y-auto pr-1">
                @foreach($participants->sortBy('seed') as $p)
                    <form method="POST" action="{{ route('admin.participants.update', $p) }}" class="flex items-center gap-2 rounded-xl bg-white/5 p-2">
                        @csrf
                        <input name="name" value="{{ $p->name }}" class="field touch w-28 rounded-lg px-2 py-1 text-sm">
                        <input name="seed" type="number" value="{{ $p->seed }}" class="field touch w-14 rounded-lg px-1 py-1 text-sm">
                        <select name="status" class="field touch rounded-lg px-1 py-1 text-xs">
                            @foreach(['approved','pending','waitlisted','rejected'] as $s)
                                <option value="{{ $s }}" {{ $p->status===$s?'selected':'' }}>{{ ucfirst($s) }}</option>
                            @endforeach
                        </select>
                        <button class="touch rounded-lg bg-gradient-to-br from-neon-cyan to-neon-magenta px-2 py-1 text-xs font-bold text-[#05060f]" title="Save">✓</button>
                        <a href="{{ route('admin.participants.remove', $p) }}" class="touch rounded-lg bg-rose-500/10 px-2 py-1 text-xs font-semibold text-rose-300" onclick="return confirm('Remove?')">✕</a>
                    </form>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Right: bracket / matches --}}
    <div class="lg:col-span-2">
        <div class="glass flex items-center justify-between rounded-2xl border border-white/10 p-4 shadow">
            <div>
                <p class="font-semibold text-white">{{ $matches->count() }} matches generated</p>
                <p class="text-xs text-slate-500">{{ $matches->where('status','completed')->count() }} completed</p>
            </div>
            <form method="POST" action="{{ route('admin.tournaments.generate', $tournament) }}" onsubmit="return confirm('Regenerate bracket? This clears scores.')">@csrf
                <button class="neon-btn touch rounded-xl px-5 py-3 font-bold transition hover:opacity-95">
                    {{ $matches->count() ? '↻ Regenerate' : '⚡ Generate' }} Bracket
                </button>
            </form>
        </div>

        @php
            $order = ['winner' => 'Winner Bracket', 'loser' => 'Loser Bracket', 'grand_final' => 'Grand Final', 'main' => 'Playoff', 'group' => 'Group Stage', 'swiss' => 'Swiss'];
            $present = array_intersect_key($order, $byRound);
        @endphp

        @forelse($present as $bt => $label)
            <h3 class="neon-title mt-6 text-lg font-bold text-white">{{ $label }}</h3>
            <div class="mt-3 space-y-4">
                @foreach($byRound[$bt] as $rNum => $rms)
                    <div class="glass rounded-2xl border border-white/10 p-3 shadow-sm">
                        <p class="mb-2 text-xs font-bold uppercase tracking-wide text-slate-400">
                            {{ $rounds->where('bracket_type',$bt)->where('round_number',$rNum)->first()->name ?? ('Round '.$rNum) }}
                        </p>
                        <div class="grid gap-2 sm:grid-cols-2">
                            @foreach($rms as $m)
                                @include('admin._match_edit', ['m' => $m])
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        @empty
            <p class="mt-6 text-slate-400">No bracket yet — generate one to start scoring.</p>
        @endforelse
    </div>
</div>
@endsection
