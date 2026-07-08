<?php

namespace App\Http\Controllers;

use App\Models\TournamentMatch as MatchModel;
use App\Models\Participant;
use App\Models\Tournament;
use App\Services\BracketEngine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Models\Admin;

class TournamentController extends Controller
{
    // ─── Public ────────────────────────────────────────────────────────────

    public function index()
    {
        $tournaments = Tournament::orderByDesc('created_at')->get();
        return view('tournaments.index', compact('tournaments'));
    }

    public function show(Tournament $tournament)
    {
        $participants = $tournament->approvedParticipants()->orderBy('seed')->get();
        $matches = $tournament->matches()->with('nextMatch', 'loserNextMatch')->get();
        $totalMatches = $matches->count();
        $completed = $matches->where('status', 'completed')->count();
        $standings = $this->computeStandings($tournament);

        return view('tournaments.show', compact('tournament', 'participants', 'matches', 'totalMatches', 'completed', 'standings'));
    }

    public function bracket(Tournament $tournament)
    {
        $rounds = $tournament->rounds()->orderBy('round_number')->get();
        $matches = $tournament->matches()->orderBy('round')->orderBy('position')->get();
        $byRound = [];
        foreach ($matches as $m) {
            $byRound[$m->bracket_type][$m->round][] = $m;
        }
        return view('tournaments.bracket', compact('tournament', 'rounds', 'byRound'));
    }

    public function standings(Tournament $tournament)
    {
        $standings = $this->computeStandings($tournament);
        return view('tournaments.standings', compact('tournament', 'standings'));
    }

    public function participants(Tournament $tournament)
    {
        $participants = $tournament->participants()->orderBy('seed')->get();
        $groups = $participants->whereNotNull('group_number')->groupBy('group_number');
        return view('tournaments.participants', compact('tournament', 'participants', 'groups'));
    }

    // ─── Admin ─────────────────────────────────────────────────────────────

    public function adminIndex()
    {
        $tournaments = Tournament::orderByDesc('created_at')->get();
        return view('admin.index', compact('tournaments'));
    }

    public function adminShow(Tournament $tournament)
    {
        $participants = $tournament->participants()->orderBy('seed')->get();
        $rounds = $tournament->rounds()->orderBy('round_number')->get();
        $matches = $tournament->matches()->orderBy('round')->orderBy('position')->get();
        $byRound = [];
        foreach ($matches as $m) {
            $byRound[$m->bracket_type][$m->round][] = $m;
        }
        return view('admin.show', compact('tournament', 'participants', 'rounds', 'matches', 'byRound'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'required|in:single_elimination,double_elimination,round_robin,swiss,group_playoff',
            'format' => 'required|in:bo1,bo3,bo5',
            'max_participants' => 'required|integer|min:2',
            'group_count' => 'nullable|integer|min:1',
            'advancing_per_group' => 'nullable|integer|min:1',
            'swiss_rounds' => 'nullable|integer|min:1',
            'venue' => 'nullable|string',
            'rules' => 'nullable|string',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
        ]);

        $data['slug'] = $this->uniqueSlug($data['name']);
        $data['status'] = 'draft';
        if ($data['type'] === 'group_playoff') {
            $data['group_count'] = max(2, (int) ($data['group_count'] ?? 2));
            $data['advancing_per_group'] = max(1, (int) ($data['advancing_per_group'] ?? 1));
        }
        if ($data['type'] === 'swiss') {
            $data['swiss_rounds'] = max(1, (int) ($data['swiss_rounds'] ?? 5));
        }

        $t = Tournament::create($data);
        return redirect()->route('admin.tournaments.show', $t->id);
    }

    public function update(Request $request, Tournament $tournament)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:draft,registration,ongoing,completed,cancelled',
            'format' => 'required|in:bo1,bo3,bo5',
            'venue' => 'nullable|string',
            'rules' => 'nullable|string',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
        ]);
        $tournament->update($data);
        return back()->with('ok', 'Tournament updated');
    }

    public function destroy(Tournament $tournament)
    {
        $tournament->delete();
        return redirect()->route('admin.tournaments.index');
    }

    public function addParticipant(Request $request, Tournament $tournament)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'seed' => 'nullable|integer|min:1',
            'status' => 'required|in:pending,approved,rejected,waitlisted',
            'group_number' => 'nullable|integer|min:1',
            'contact' => 'nullable|string',
        ]);
        if (empty($data['seed'])) {
            $data['seed'] = $tournament->participants()->max('seed') + 1;
        }
        $tournament->participants()->create($data);
        return back()->with('ok', 'Participant added');
    }

    public function updateParticipant(Request $request, Participant $participant)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'seed' => 'nullable|integer|min:1',
            'status' => 'required|in:pending,approved,rejected,waitlisted',
            'group_number' => 'nullable|integer|min:1',
            'contact' => 'nullable|string',
        ]);
        $participant->update($data);
        return back()->with('ok', 'Participant updated');
    }

    public function removeParticipant(Participant $participant)
    {
        $participant->delete();
        return back()->with('ok', 'Participant removed');
    }

    public function generate(Tournament $tournament)
    {
        BracketEngine::build($tournament);
        return back()->with('ok', 'Bracket generated');
    }

    public function updateMatch(Request $request, MatchModel $match)
    {
        $data = $request->validate([
            'score1' => 'nullable|integer|min:0',
            'score2' => 'nullable|integer|min:0',
            'winner_id' => 'nullable|integer',
            'status' => 'nullable|in:pending,scheduled,in_progress,completed,walkover,cancelled',
            'venue' => 'nullable|string',
            'scheduled_at' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        $match->fill($data);

        // Auto-determine winner from score for bo1 / when not explicitly set
        if ($match->status === 'completed' && empty($data['winner_id']) && $match->score1 !== null && $match->score2 !== null) {
            if ($match->score1 > $match->score2) {
                $match->winner_id = $match->player1_id;
            } elseif ($match->score2 > $match->score1) {
                $match->winner_id = $match->player2_id;
            }
        }

        $match->save();

        if ($match->status === 'completed' && $match->winner_id) {
            BracketEngine::propagateWinners($match->tournament);
        }

        return back()->with('ok', 'Match updated');
    }

    public function loginForm()
    {
        return view('admin.login');
    }

    public function authenticate(Request $request)
    {
        $data = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $admin = Admin::where('username', $data['username'])->first();
        if ($admin && Hash::check($data['password'], $admin->password)) {
            session([
                'admin_id' => $admin->id,
                'admin_authed' => true,
                'admin_username' => $admin->username,
            ]);
            return redirect()->route('admin.tournaments.index')->with('ok', 'Welcome back, ' . $admin->username);
        }

        return back()->withErrors(['login' => 'Invalid username or password'])->withInput($request->only('username'));
    }

    public function logout()
    {
        session()->forget(['admin_id', 'admin_authed', 'admin_username']);
        return redirect()->route('tournaments.index');
    }

    // ─── Helpers ───────────────────────────────────────────────────────────

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'tournament';
        $slug = $base;
        $i = 1;
        while (Tournament::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    private function computeStandings(Tournament $tournament): array
    {
        $matches = $tournament->matches()->where('status', 'completed')->get();
        $rows = [];
        foreach ($tournament->participants as $p) {
            $rows[$p->id] = [
                'participant' => $p,
                'played' => 0,
                'won' => 0,
                'lost' => 0,
                'drawn' => 0,
                'points' => 0,
                'score_for' => 0,
                'score_against' => 0,
            ];
        }

        if ($tournament->type === 'round_robin' || $tournament->type === 'swiss' || $tournament->type === 'group_playoff') {
            foreach ($matches as $m) {
                if (!$m->winner_id || ($m->score1 === null && $m->score2 === null)) {
                    continue;
                }
                $p1 = $m->player1_id;
                $p2 = $m->player2_id;
                if (isset($rows[$p1])) {
                    $rows[$p1]['played']++;
                    $rows[$p1]['score_for'] += (int) $m->score1;
                    $rows[$p1]['score_against'] += (int) $m->score2;
                    if ($m->winner_id == $p1) {
                        $rows[$p1]['won']++;
                        $rows[$p1]['points'] += 3;
                    } elseif ($m->winner_id == $p2) {
                        $rows[$p1]['lost']++;
                        $rows[$p1]['points'] += 0;
                    } else {
                        $rows[$p1]['drawn']++;
                        $rows[$p1]['points'] += 1;
                    }
                }
                if (isset($rows[$p2])) {
                    $rows[$p2]['played']++;
                    $rows[$p2]['score_for'] += (int) $m->score2;
                    $rows[$p2]['score_against'] += (int) $m->score1;
                    if ($m->winner_id == $p2) {
                        $rows[$p2]['won']++;
                        $rows[$p2]['points'] += 3;
                    } elseif ($m->winner_id == $p1) {
                        $rows[$p2]['lost']++;
                        $rows[$p2]['points'] += 0;
                    } else {
                        $rows[$p2]['drawn']++;
                        $rows[$p2]['points'] += 1;
                    }
                }
            }
            usort($rows, fn ($a, $b) => $b['points'] <=> $a['points'] ?: ($b['score_for'] - $b['score_against']) <=> ($a['score_for'] - $a['score_against']));
        }

        return array_values($rows);
    }
}
