@extends('layouts.app')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
    <div>
        <a href="{{ route('admin.tournaments.index') }}" class="text-sm font-semibold text-slate-500 hover:text-slate-800">← Admin</a>
        <h1 class="mt-1 font-display text-2xl font-extrabold tracking-tight text-slate-900">{{ $tournament->name }}</h1>
        <p class="text-xs text-slate-400">{{ $tournament->typeLabel() }} · {{ $tournament->formatLabel() }}</p>
    </div>
    <div class="flex gap-2">
        <a href="{{ route('tournaments.show', $tournament) }}" class="touch inline-flex items-center rounded-xl border border-slate-300 bg-white/70 px-4 text-sm font-semibold text-slate-700 hover:bg-white">Public view</a>
        <form method="POST" action="{{ route('admin.tournaments.destroy', $tournament) }}" onsubmit="return confirm('Delete this tournament?')">@csrf
            <button class="touch inline-flex items-center rounded-xl border border-red-200 bg-red-50 px-4 text-sm font-semibold text-red-600 hover:bg-red-100">Delete</button>
        </form>
    </div>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-3">
    {{-- Left: settings + participants --}}
    <div class="space-y-6 lg:col-span-1">
        <form method="POST" action="{{ route('admin.tournaments.update', $tournament) }}" class="rounded-3xl border border-white/70 bg-white/80 p-5 shadow">
            @csrf
            <h2 class="font-display text-lg font-bold text-slate-900">Settings</h2>
            <div class="mt-3 space-y-3">
                <input name="name" value="{{ $tournament->name }}" class="touch w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-base">
                <select name="status" class="touch w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-base">
                    @foreach(['draft','registration','ongoing','completed','cancelled'] as $s)
                        <option value="{{ $s }}" {{ $tournament->status===$s?'selected':'' }}>{{ ucfirst($s) }}</option>
                    @endforeach
                </select>
                <select name="format" class="touch w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-base">
                    @foreach(['bo1','bo3','bo5'] as $f)
                        <option value="{{ $f }}" {{ $tournament->format===$f?'selected':'' }}>{{ $tournament->formatLabels()[$f] }}</option>
                    @endforeach
                </select>
                <input name="venue" value="{{ $tournament->venue }}" placeholder="Venue" class="touch w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-base">
                <textarea name="rules" rows="2" placeholder="Rules" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-base">{{ $tournament->rules }}</textarea>
            </div>
            <button class="touch mt-4 w-full rounded-xl bg-slate-900 py-2.5 font-bold text-white hover:bg-slate-800">Save settings</button>
        </form>

        <div class="rounded-3xl border border-white/70 bg-white/80 p-5 shadow">
            <h2 class="font-display text-lg font-bold text-slate-900">Participants ({{ $participants->count() }})</h2>
            <form method="POST" action="{{ route('admin.tournaments.participants.store', $tournament) }}" class="mt-3 grid grid-cols-2 gap-2">
                @csrf
                <input name="name" placeholder="Name" required class="touch col-span-2 rounded-xl border border-slate-300 bg-white px-3 py-2 text-base">
                <input name="seed" type="number" placeholder="Seed" class="touch rounded-xl border border-slate-300 bg-white px-3 py-2 text-base">
                <select name="status" class="touch rounded-xl border border-slate-300 bg-white px-2 py-2 text-base">
                    <option value="approved">Approved</option>
                    <option value="pending">Pending</option>
                    <option value="waitlisted">Waitlisted</option>
                    <option value="rejected">Rejected</option>
                </select>
                @if($tournament->type==='group_playoff')
                    <input name="group_number" type="number" placeholder="Group #" class="touch col-span-2 rounded-xl border border-slate-300 bg-white px-3 py-2 text-base">
                @endif
                <button class="touch col-span-2 rounded-xl bg-emerald-600 py-2 font-bold text-white hover:bg-emerald-700">+ Add</button>
            </form>
            <div class="mt-4 max-h-72 space-y-2 overflow-y-auto pr-1">
                @foreach($participants->sortBy('seed') as $p)
                    <form method="POST" action="{{ route('admin.participants.update', $p) }}" class="flex items-center gap-2 rounded-xl bg-slate-50 p-2">
                        @csrf
                        <input name="name" value="{{ $p->name }}" class="touch w-28 rounded-lg border border-slate-200 bg-white px-2 py-1 text-sm">
                        <input name="seed" type="number" value="{{ $p->seed }}" class="touch w-14 rounded-lg border border-slate-200 bg-white px-1 py-1 text-sm">
                        <select name="status" class="touch rounded-lg border border-slate-200 bg-white px-1 py-1 text-xs">
                            @foreach(['approved','pending','waitlisted','rejected'] as $s)
                                <option value="{{ $s }}" {{ $p->status===$s?'selected':'' }}>{{ ucfirst($s) }}</option>
                            @endforeach
                        </select>
                        <button class="touch rounded-lg bg-slate-900 px-2 py-1 text-xs font-semibold text-white" title="Save">✓</button>
                        <a href="{{ route('admin.participants.remove', $p) }}" class="touch rounded-lg bg-red-100 px-2 py-1 text-xs font-semibold text-red-600" onclick="return confirm('Remove?')">✕</a>
                    </form>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Right: bracket / matches --}}
    <div class="lg:col-span-2">
        <div class="flex items-center justify-between rounded-2xl border border-white/70 bg-white/80 p-4 shadow">
            <div>
                <p class="font-semibold text-slate-900">{{ $matches->count() }} matches generated</p>
                <p class="text-xs text-slate-400">{{ $matches->where('status','completed')->count() }} completed</p>
            </div>
            <form method="POST" action="{{ route('admin.tournaments.generate', $tournament) }}" onsubmit="return confirm('Regenerate bracket? This clears scores.')">@csrf
                <button class="touch rounded-xl bg-gradient-to-br from-emerald-500 to-violet-500 px-5 py-3 font-bold text-white shadow-lg shadow-emerald-500/30 hover:opacity-95">
                    {{ $matches->count() ? '↻ Regenerate' : '⚡ Generate' }} Bracket
                </button>
            </form>
        </div>

        @php
            $order = ['winner' => 'Winner Bracket', 'loser' => 'Loser Bracket', 'grand_final' => 'Grand Final', 'main' => 'Playoff', 'group' => 'Group Stage', 'swiss' => 'Swiss'];
            $present = array_intersect_key($order, $byRound);
        @endphp

        @forelse($present as $bt => $label)
            <h3 class="mt-6 font-display text-lg font-bold text-slate-900">{{ $label }}</h3>
            <div class="mt-3 space-y-4">
                @foreach($byRound[$bt] as $rNum => $rms)
                    <div class="rounded-2xl border border-white/70 bg-white/80 p-3 shadow-sm">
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
