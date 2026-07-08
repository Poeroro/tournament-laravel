<?php
// Standalone invariant + simulation test for BracketEngine (no DB needed).
require __DIR__ . '/vendor/autoload.php';

use App\Models\Tournament;
use App\Services\BracketEngine;

function makeTournament(array $attrs): Tournament
{
    $t = new Tournament();
    foreach ($attrs as $k => $v) {
        $t->$k = $v;
    }
    return $t;
}

function participants(int $n): array
{
    $out = [];
    for ($i = 1; $i <= $n; $i++) {
        $out[] = ['id' => $i, 'name' => "P$i", 'seed' => $i, 'group_number' => null];
    }
    return $out;
}

function simulate(array $matches): array
{
    $byKey = [];
    foreach ($matches as &$m) {
        $byKey[$m['key']] = $m;
    }
    unset($m);
    $changed = true;
    $steps = 0;
    while ($changed && $steps++ < 2000) {
        $changed = false;
        foreach ($byKey as $k => &$m) {
            if ($m['winner_id'] !== null && $m['status'] === 'completed') {
                // propagate existing winner
                if ($m['next_match_key'] && isset($byKey[$m['next_match_key']])) {
                    $nm = &$byKey[$m['next_match_key']];
                    $slot = $m['next_match_slot'];
                    if ($slot === 0 && $nm['player1_id'] === null) {
                        $nm['player1_id'] = $m['winner_id'];
                        $nm['player1_name'] = $m['player1_name'];
                        $changed = true;
                    } elseif ($slot === 1 && $nm['player2_id'] === null) {
                        $nm['player2_id'] = $m['winner_id'];
                        $nm['player2_name'] = $m['player1_name'];
                        $changed = true;
                    }
                }
                if ($m['loser_next_match_key'] && isset($byKey[$m['loser_next_match_key']])) {
                    $ln = &$byKey[$m['loser_next_match_key']];
                    $lslot = $m['loser_next_match_slot'];
                    $loser = ($m['winner_id'] == $m['player1_id']) ? $m['player2_id'] : $m['player1_id'];
                    $loserName = ($m['winner_id'] == $m['player1_id']) ? $m['player2_name'] : $m['player1_name'];
                    if ($lslot === 0 && $ln['player1_id'] === null) {
                        $ln['player1_id'] = $loser;
                        $ln['player1_name'] = $loserName;
                        $changed = true;
                    } elseif ($lslot === 1 && $ln['player2_id'] === null) {
                        $ln['player2_id'] = $loser;
                        $ln['player2_name'] = $loserName;
                        $changed = true;
                    }
                }
            } elseif (($m['bye_slot'] ?? null) !== null && $m['status'] !== 'completed') {
                if ($m['bye_slot'] === 0 && $m['player1_id'] === null && $m['player2_id'] !== null) {
                    $m['winner_id'] = $m['player2_id'];
                } elseif ($m['bye_slot'] === 1 && $m['player2_id'] === null && $m['player1_id'] !== null) {
                    $m['winner_id'] = $m['player1_id'];
                } else {
                    continue;
                }
                $m['status'] = 'completed';
                $changed = true;
            } elseif ($m['player1_id'] !== null && $m['player2_id'] !== null && $m['status'] !== 'completed') {
                $m['winner_id'] = $m['player1_id'];
                $m['status'] = 'completed';
                $changed = true;
            }
        }
        unset($m);
    }
    return $byKey;
}

$allOk = true;
$cases = [
    'single_elimination' => [2, 3, 5, 8, 16],
    'double_elimination' => [2, 3, 4, 7, 8, 16],
    'round_robin'        => [3, 4, 5, 6, 10],
    'swiss'              => [4, 5, 8, 13],
    'group_playoff'      => [4, 6, 8, 12],
];

foreach ($cases as $type => $sizes) {
    foreach ($sizes as $n) {
        $t = makeTournament([
            'type' => $type,
            'format' => 'bo1',
            'score_target' => null,
            'group_count' => 2,
            'advancing_per_group' => 1,
            'swiss_rounds' => null,
        ]);
        $res = BracketEngine::generate($t, participants($n));
        $ms = $res['matches'];
        $keys = array_flip(array_column($ms, 'key'));

        $errors = [];
        // 1. all next/loser keys resolve
        foreach ($ms as $m) {
            if ($m['next_match_key'] !== null && !isset($keys[$m['next_match_key']])) {
                $errors[] = "next key missing: {$m['key']} -> {$m['next_match_key']}";
            }
            if ($m['loser_next_match_key'] !== null && !isset($keys[$m['loser_next_match_key']])) {
                $errors[] = "loser key missing: {$m['key']} -> {$m['loser_next_match_key']}";
            }
        }

        // 2. simulate
        $sim = simulate($ms);
        $pending = 0;
        $completed = 0;
        $finalWinner = null;
        foreach ($sim as $m) {
            if ($m['status'] === 'completed') {
                $completed++;
            } else {
                $pending++;
            }
        }

        // check completeness: every non-bye match should be completed after sim
        $stuckReady = 0;
        foreach ($sim as $m) {
            if ($m['status'] !== 'completed' && $m['player1_id'] !== null && $m['player2_id'] !== null) {
                $stuckReady++;
            }
        }

        // 3. champion check for elimination types (group playoff playoff uses manual placeholders)
        if (in_array($type, ['single_elimination', 'double_elimination'])) {
            // find the final match (no next_match_key)
            $finals = array_filter($sim, fn ($m) => $m['next_match_key'] === null && $m['bracket_type'] !== 'group');
            foreach ($finals as $f) {
                if ($f['winner_id'] === null) {
                    $errors[] = "final has no winner after sim";
                }
            }
        }

        $ok = empty($errors) && $stuckReady === 0;
        if (!$ok) {
            $allOk = false;
        }
        printf(
            "%-22s n=%-3d matches=%-4d completed=%-4d pending=%-3d stuckReady=%-2d %s\n",
            $type, $n, count($ms), $completed, $pending, $stuckReady,
            $ok ? 'OK' : ('FAIL: ' . implode('; ', $errors))
        );
    }
}

echo $allOk ? "\nALL TESTS PASSED\n" : "\nSOME TESTS FAILED\n";
