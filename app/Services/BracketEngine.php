<?php

namespace App\Services;

use App\Models\TournamentMatch as MatchModel;
use App\Models\Round;
use App\Models\Tournament;
use Illuminate\Support\Facades\DB;

/**
 * Pure bracket-generation engine. Produces match/round specs with internal
 * "key" linking (next_match_key / loser_next_match_key) that the controller
 * resolves to real DB ids after insertion.
 */
class BracketEngine
{
    // ─── Public API ──────────────────────────────────────────────────────────

    public static function generate(Tournament $t, array $participants): array
    {
        $format = $t->format;
        $scoreTarget = $t->score_target;

        return match ($t->type) {
            'single_elimination' => self::singleElimination($participants, $format, $scoreTarget),
            'double_elimination' => self::doubleElimination($participants, $format, $scoreTarget),
            'round_robin'        => self::roundRobin($participants, $format, $scoreTarget),
            'swiss'              => self::swiss($participants, $format, $scoreTarget, $t->swiss_rounds),
            'group_playoff'      => self::groupPlayoff($participants, $format, $t->group_count, $t->advancing_per_group, $scoreTarget),
            default              => ['matches' => [], 'rounds' => [], 'groups' => []],
        };
    }

    /**
     * Apply a score to a match, determine the winner, and propagate.
     */
    public static function applyResult(MatchModel $m, int $score1, int $score2): void
    {
        $m->score1 = max(0, $score1);
        $m->score2 = max(0, $score2);

        if ($m->score1 == $m->score2) {
            // Tie: leave undecided (status stays, no winner)
            $m->winner_id = null;
            $m->status = 'completed';
            $m->save();
            return;
        }

        $m->winner_id = $m->score1 > $m->score2 ? $m->player1_id : $m->player2_id;
        $m->status = 'completed';
        $m->save();

        self::propagateWinners($m->tournament);
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    private static function fillSlot(MatchModel $next, ?int $slot, ?int $pid, ?string $name): bool
    {
        if ($pid === null || $slot === null) {
            return false;
        }
        if ($slot === 0 && $next->player1_id === null) {
            $next->player1_id = $pid;
            $next->player1_name = $name;
            $next->save();
            return true;
        }
        if ($slot === 1 && $next->player2_id === null) {
            $next->player2_id = $pid;
            $next->player2_name = $name;
            $next->save();
            return true;
        }
        return false;
    }

    private static function loserId(MatchModel $m): ?int
    {
        if (!$m->winner_id) {
            return null;
        }
        return $m->winner_id == $m->player1_id ? $m->player2_id : $m->player1_id;
    }

    private static function loserName(MatchModel $m): ?string
    {
        $id = self::loserId($m);
        if ($id === null) {
            return null;
        }
        return $id == $m->player1_id ? $m->player2_name : $m->player1_name;
    }

    private static function nextPow2(int $n): int
    {
        if ($n <= 1) {
            return 1;
        }
        return 1 << (int) ceil(log($n, 2));
    }

    private static function shuffle(array $a): array
    {
        shuffle($a);
        return $a;
    }

    /**
     * Place $items into a bracket of size $size, spreading null "byes" across
     * odd indices so no two byes are ever adjacent (which would collapse a pair).
     */
    private static function interleave(array $items, int $size): array
    {
        $out = [];
        $nulls = $size - count($items);
        $ii = 0;
        $ni = 0;
        for ($i = 0; $i < $size; $i++) {
            if ($i % 2 === 1 && $ni < $nulls) {
                $out[] = null;
                $ni++;
            } else {
                $out[] = $ii < count($items) ? $items[$ii++] : null;
            }
        }
        return $out;
    }

    private static function matchIsBye(array $matches, string $key): bool
    {
        foreach ($matches as $m) {
            if ($m['key'] === $key) {
                $p1 = $m['player1_id'];
                $p2 = $m['player2_id'];
                return ($p1 === null) !== ($p2 === null);
            }
        }
        return false;
    }

    private static function makeMatch(
        int $round, int $position, string $bracket, ?int $group,
        ?int $p1, ?string $p1n, ?int $p2, ?string $p2n, ?int $scoreTarget, string $key
    ): array {
        $bye = ($p1 === null) !== ($p2 === null);
        $winner = $bye ? ($p1 ?? $p2) : null;
        return [
            'key'                    => $key,
            'round'                  => $round,
            'position'               => $position,
            'bracket_type'           => $bracket,
            'group_number'           => $group,
            'player1_id'             => $p1,
            'player1_name'           => $p1n,
            'player2_id'             => $p2,
            'player2_name'           => $p2n,
            'score1'                 => 0,
            'score2'                 => 0,
            'winner_id'              => $winner,
            'status'                 => $bye ? 'completed' : 'pending',
            'next_match_key'         => null,
            'next_match_slot'        => null,
            'loser_next_match_key'   => null,
            'loser_next_match_slot'  => null,
            'score_target'           => $scoreTarget,
        ];
    }

    private static function roundName(int $r, int $total): string
    {
        if ($r === $total) {
            return 'Final';
        }
        if ($r === $total - 1) {
            return 'Semi-Finals';
        }
        if ($r === $total - 2) {
            return 'Quarter-Finals';
        }
        return "Round $r";
    }

    private static function linkRoundsByType(array &$matches, string $bracket): void
    {
        $byRound = [];
        foreach ($matches as $i => $m) {
            if ($m['bracket_type'] === $bracket) {
                $byRound[$m['round']][$m['position']] = $i;
            }
        }
        ksort($byRound);
        $roundNums = array_keys($byRound);
        for ($i = 0; $i < count($roundNums) - 1; $i++) {
            $cur = $byRound[$roundNums[$i]];
            $nxt = $byRound[$roundNums[$i + 1]] ?? [];
            ksort($cur);
            ksort($nxt);
            foreach (array_keys($cur) as $pos) {
                $idx = $cur[$pos];
                $nextPos = intdiv($pos, 2);
                if (isset($nxt[$nextPos])) {
                    $nxtIdx = $nxt[$nextPos];
                    $matches[$idx]['next_match_key'] = $matches[$nxtIdx]['key'];
                    $matches[$idx]['next_match_slot'] = $pos % 2;
                }
            }
        }
    }

    // ─── Single Elimination ──────────────────────────────────────────────────

    private static function singleElimination(array $participants, $format, $scoreTarget): array
    {
        $matches = [];
        $rounds = [];
        $count = count($participants);
        if ($count === 0) {
            return compact('matches', 'rounds');
        }

        $sorted = $participants;
        usort($sorted, fn ($a, $b) => $a['seed'] <=> $b['seed']);
        $sorted = self::shuffle($sorted);

        $S = self::nextPow2($count);
        $byeCount = $S - $count;

        $players = array_map(fn ($p) => ['id' => $p['id'], 'name' => $p['name']], $sorted);
        $slots = self::interleave($players, $S);

        $totalRounds = (int) log($S, 2);
        $current = $slots;
        for ($r = 0; $r < $totalRounds; $r++) {
            $roundNum = $r + 1;
            $rounds[] = ['round_number' => $roundNum, 'bracket_type' => 'main', 'name' => self::roundName($roundNum, $totalRounds)];
            $next = [];
            $mp = 0;
            for ($pos = 0; $pos < count($current); $pos += 2) {
                $a = $current[$pos];
                $b = $current[$pos + 1] ?? null;
                if ($a === null && $b === null) {
                    $next[] = null;
                    continue;
                }
                $key = "se_r{$roundNum}_p{$mp}";
                $matches[] = self::makeMatch(
                    $roundNum, $mp, 'main', null,
                    $a['id'] ?? null, $a['name'] ?? null,
                    $b['id'] ?? null, $b['name'] ?? null,
                    $scoreTarget, $key
                );
                $next[] = ['match' => $key];
                $mp++;
            }
            $current = $next;
        }

        self::linkRoundsByType($matches, 'main');
        return compact('matches', 'rounds');
    }

    // ─── Double Elimination ──────────────────────────────────────────────────

    private static function doubleElimination(array $participants, $format, $scoreTarget): array
    {
        $matches = [];
        $rounds = [];
        $count = count($participants);
        if ($count === 0) {
            return compact('matches', 'rounds');
        }

        $sorted = $participants;
        usort($sorted, fn ($a, $b) => $a['seed'] <=> $b['seed']);
        $sorted = self::shuffle($sorted);

        $S = self::nextPow2($count);
        $k = (int) log($S, 2);
        $byeCount = $S - $count;

        $players = array_map(fn ($p) => ['id' => $p['id'], 'name' => $p['name']], $sorted);
        $slots = self::interleave($players, $S);

        // Winner bracket
        $wbKeys = [];
        $current = $slots;
        for ($r = 0; $r < $k; $r++) {
            $roundNum = $r + 1;
            $name = $roundNum === $k ? 'Winner Bracket Final' : "Winner Bracket Round $roundNum";
            $rounds[] = ['round_number' => $roundNum, 'bracket_type' => 'winner', 'name' => $name];
            $next = [];
            $mp = 0;
            for ($pos = 0; $pos < count($current); $pos += 2) {
                $a = $current[$pos];
                $b = $current[$pos + 1] ?? null;
                if ($a === null && $b === null) {
                    $next[] = null;
                    continue;
                }
                $key = "de_wb_r{$roundNum}_p{$mp}";
                $matches[] = self::makeMatch(
                    $roundNum, $mp, 'winner', null,
                    $a['id'] ?? null, $a['name'] ?? null,
                    $b['id'] ?? null, $b['name'] ?? null,
                    $scoreTarget, $key
                );
                $wbKeys[$roundNum][] = $key;
                $next[] = ['match' => $key];
                $mp++;
            }
            $current = $next;
        }
        self::linkRoundsByType($matches, 'winner');

        $lastLB = 2 * $k - 2;

        // Loser bracket round 1: pair WR1 losers (skip entirely when k=1)
        $wr1 = $wbKeys[1] ?? [];
        $lb1Keys = [];
        $lb1Bye = [];
        if ($k >= 2) {
            for ($q = 0; $q < count($wr1); $q += 2) {
                $aKey = $wr1[$q];
                $bKey = $wr1[$q + 1] ?? null;
                $aBye = self::matchIsBye($matches, $aKey);
                $bBye = $bKey !== null && self::matchIsBye($matches, $bKey);
                $byeSlot = $aBye ? 0 : ($bBye ? 1 : null);
                $j = intdiv($q, 2);
                $key = "de_lb_r1_p{$j}";
                $matches[] = self::makeMatch(1, $j, 'loser', null, null, null, null, null, $scoreTarget, $key);
                $lb1Keys[] = $key;
                $lb1Bye[$key] = $byeSlot;
            }
            $lbKeys = [1 => $lb1Keys];
            $rounds[] = ['round_number' => 1, 'bracket_type' => 'loser', 'name' => 'Loser Bracket Round 1'];

            // LB rounds 2..lastLB
            for ($r = 2; $r <= $lastLB; $r++) {
                $isDrop = ($r % 2 === 0);
                $name = $r === $lastLB ? 'Loser Bracket Final' : "Loser Bracket Round $r";
                $rounds[] = ['round_number' => $r, 'bracket_type' => 'loser', 'name' => $name];
                $prevKeys = $lbKeys[$r - 1];
                $matchCount = $isDrop ? count($prevKeys) : intdiv(count($prevKeys), 2);
                $roundKeys = [];
                for ($p = 0; $p < $matchCount; $p++) {
                    $key = "de_lb_r{$r}_p{$p}";
                    $matches[] = self::makeMatch($r, $p, 'loser', null, null, null, null, null, $scoreTarget, $key);
                    $roundKeys[] = $key;
                }
                $lbKeys[$r] = $roundKeys;
            }
        } else {
            $lbKeys = [];
        }

        // Grand Final
        $gfRound = $lastLB + 1;
        $gfKey = 'de_gf';
        $matches[] = self::makeMatch($gfRound, 0, 'grand_final', null, null, null, null, null, $scoreTarget, $gfKey);
        $rounds[] = ['round_number' => $gfRound, 'bracket_type' => 'grand_final', 'name' => 'Grand Final'];

        // ── Resolve all links via key → index map ──
        $idx = [];
        foreach ($matches as $i => $m) {
            $idx[$m['key']] = $i;
        }
        $set = function (string $key, string $field, $value) use (&$matches, $idx) {
            if (isset($idx[$key])) {
                $matches[$idx[$key]][$field] = $value;
            }
        };

        // LB R1 bye slots
        foreach ($lb1Bye as $lbKey => $byeSlot) {
            if ($byeSlot !== null) {
                $set($lbKey, 'bye_slot', $byeSlot);
            }
        }

        // WR1 losers → LB R1
        for ($q = 0; $q < count($wr1); $q += 2) {
            $j = intdiv($q, 2);
            $lbKey = $lb1Keys[$j] ?? null;
            if ($lbKey) {
                if (isset($wr1[$q])) {
                    $set($wr1[$q], 'loser_next_match_key', $lbKey);
                    $set($wr1[$q], 'loser_next_match_slot', 0);
                }
                if (isset($wr1[$q + 1])) {
                    $set($wr1[$q + 1], 'loser_next_match_key', $lbKey);
                    $set($wr1[$q + 1], 'loser_next_match_slot', 1);
                }
            }
        }

        // LB rounds 2..lastLB links
        for ($r = 2; $r <= $lastLB; $r++) {
            $isDrop = ($r % 2 === 0);
            $prevKeys = $lbKeys[$r - 1];
            $roundKeys = $lbKeys[$r];
            if ($isDrop) {
                $d = intdiv($r, 2) + 1;
                $wrD = $wbKeys[$d] ?? [];
                for ($p = 0; $p < count($roundKeys); $p++) {
                    $nk = $roundKeys[$p];
                    if (isset($prevKeys[$p])) {
                        $set($prevKeys[$p], 'next_match_key', $nk);
                        $set($prevKeys[$p], 'next_match_slot', 0);
                    }
                    if (isset($wrD[$p])) {
                        $set($wrD[$p], 'loser_next_match_key', $nk);
                        $set($wrD[$p], 'loser_next_match_slot', 1);
                    }
                }
            } else {
                for ($p = 0; $p < count($roundKeys); $p++) {
                    $nk = $roundKeys[$p];
                    if (isset($prevKeys[2 * $p])) {
                        $set($prevKeys[2 * $p], 'next_match_key', $nk);
                        $set($prevKeys[2 * $p], 'next_match_slot', 0);
                    }
                    if (isset($prevKeys[2 * $p + 1])) {
                        $set($prevKeys[2 * $p + 1], 'next_match_key', $nk);
                        $set($prevKeys[2 * $p + 1], 'next_match_slot', 1);
                    }
                }
            }
        }

        // WB final → GF, LB final → GF
        $wbFinalKey = ($wbKeys[$k] ?? [])[0] ?? null;
        $lbFinalKey = ($lbKeys[$lastLB] ?? [])[0] ?? null;
        if ($wbFinalKey) {
            $set($wbFinalKey, 'next_match_key', $gfKey);
            $set($wbFinalKey, 'next_match_slot', 0);
            // Loser drops to LB final if it exists, otherwise straight into GF slot 1
            $loserTarget = $lbFinalKey ?? $gfKey;
            $set($wbFinalKey, 'loser_next_match_key', $loserTarget);
            $set($wbFinalKey, 'loser_next_match_slot', 1);
        }
        if ($lbFinalKey) {
            $set($lbFinalKey, 'next_match_key', $gfKey);
            $set($lbFinalKey, 'next_match_slot', 1);
        }

        return compact('matches', 'rounds');
    }

    // ─── Round Robin ─────────────────────────────────────────────────────────

    private static function roundRobin(array $participants, $format, $scoreTarget): array
    {
        $matches = [];
        $rounds = [];
        $count = count($participants);
        if ($count < 2) {
            return compact('matches', 'rounds');
        }

        $arr = self::shuffle($participants);
        if ($count % 2 !== 0) {
            $arr[] = null;
        }
        $n = count($arr);
        $totalRounds = $n - 1;
        $perRound = intdiv($n, 2);

        for ($r = 0; $r < $totalRounds; $r++) {
            $roundNum = $r + 1;
            $rounds[] = ['round_number' => $roundNum, 'bracket_type' => 'group', 'name' => "Round $roundNum"];
            for ($pos = 0; $pos < $perRound; $pos++) {
                $p1 = $arr[$pos];
                $p2 = $arr[$n - 1 - $pos];
                if ($p1 === null || $p2 === null || $p1['id'] === $p2['id']) {
                    continue;
                }
                $key = "rr_r{$roundNum}_p{$pos}";
                $matches[] = self::makeMatch(
                    $roundNum, $pos, 'group', null,
                    $p1['id'], $p1['name'], $p2['id'], $p2['name'],
                    $scoreTarget, $key
                );
            }
            $fixed = $arr[0];
            $rest = array_slice($arr, 1);
            $last = array_pop($rest);
            array_unshift($rest, $last);
            $arr[0] = $fixed;
            for ($i = 1; $i < $n; $i++) {
                $arr[$i] = $rest[$i - 1];
            }
        }

        return compact('matches', 'rounds');
    }

    // ─── Swiss ───────────────────────────────────────────────────────────────

    private static function swiss(array $participants, $format, $scoreTarget, $totalRounds): array
    {
        $matches = [];
        $rounds = [];
        $count = count($participants);
        if ($count < 2) {
            return compact('matches', 'rounds');
        }

        $numRounds = $totalRounds ?? max(3, (int) floor(log($count, 2)) + 1);
        $shuffled = self::shuffle($participants);

        $standings = [];
        foreach ($shuffled as $p) {
            $standings[$p['id']] = ['p' => $p, 'w' => 0, 'l' => 0, 'd' => 0, 'pf' => 0, 'pa' => 0, 'opp' => []];
        }

        for ($r = 0; $r < $numRounds; $r++) {
            $roundNum = $r + 1;
            $rounds[] = ['round_number' => $roundNum, 'bracket_type' => 'swiss', 'name' => "Swiss Round $roundNum"];

            $sorted = array_values($standings);
            usort($sorted, function ($a, $b) {
                if ($b['w'] !== $a['w']) {
                    return $b['w'] <=> $a['w'];
                }
                return ($b['pf'] - $b['pa']) <=> ($a['pf'] - $a['pa']);
            });

            $roundMatches = [];

            if ($r === 0) {
                for ($i = 0; $i < count($sorted) - 1; $i += 2) {
                    $e1 = $sorted[$i];
                    $e2 = $sorted[$i + 1];
                    $key = "sw_r{$roundNum}_p" . count($roundMatches);
                    $matches[] = self::makeMatch(
                        $roundNum, count($roundMatches), 'swiss', null,
                        $e1['p']['id'], $e1['p']['name'], $e2['p']['id'], $e2['p']['name'],
                        $scoreTarget, $key
                    );
                    $roundMatches[] = $key;
                    $e1['opp'][] = $e2['p']['id'];
                    $e2['opp'][] = $e1['p']['id'];
                }
            } else {
                $groups = [];
                foreach ($sorted as $e) {
                    $keyG = $e['w'] . '-' . $e['d'];
                    $groups[$keyG][] = $e;
                }

                $unpaired = [];
                foreach ($groups as $group) {
                    $pairedInGroup = [];
                    for ($i = 0; $i < count($group); $i++) {
                        if (isset($pairedInGroup[$group[$i]['p']['id']])) {
                            continue;
                        }
                        $pairedWith = null;
                        for ($j = $i + 1; $j < count($group); $j++) {
                            if (isset($pairedInGroup[$group[$j]['p']['id']])) {
                                continue;
                            }
                            if (!in_array($group[$j]['p']['id'], $group[$i]['opp'])) {
                                $pairedWith = $group[$j];
                                break;
                            }
                        }
                        if ($pairedWith) {
                            $e1 = $group[$i];
                            $e2 = $pairedWith;
                            $key = "sw_r{$roundNum}_p" . count($roundMatches);
                            $matches[] = self::makeMatch(
                                $roundNum, count($roundMatches), 'swiss', null,
                                $e1['p']['id'], $e1['p']['name'], $e2['p']['id'], $e2['p']['name'],
                                $scoreTarget, $key
                            );
                            $roundMatches[] = $key;
                            $e1['opp'][] = $e2['p']['id'];
                            $e2['opp'][] = $e1['p']['id'];
                            $pairedInGroup[$e1['p']['id']] = 1;
                            $pairedInGroup[$e2['p']['id']] = 1;
                        }
                    }
                    foreach ($group as $e) {
                        if (!isset($pairedInGroup[$e['p']['id']])) {
                            $unpaired[] = $e;
                        }
                    }
                }

                for ($i = 0; $i < count($unpaired) - 1; $i += 2) {
                    $e1 = $unpaired[$i];
                    $e2 = $unpaired[$i + 1];
                    if (in_array($e2['p']['id'], $e1['opp'])) {
                        $swapped = false;
                        for ($j = $i + 2; $j < count($unpaired); $j++) {
                            if (isset($usedU[$unpaired[$j]['p']['id']]) || in_array($unpaired[$j]['p']['id'], $e1['opp'])) {
                                continue;
                            }
                            $eAlt = $unpaired[$j];
                            $key = "sw_r{$roundNum}_p" . count($roundMatches);
                            $matches[] = self::makeMatch(
                                $roundNum, count($roundMatches), 'swiss', null,
                                $e1['p']['id'], $e1['p']['name'], $eAlt['p']['id'], $eAlt['p']['name'],
                                $scoreTarget, $key
                            );
                            $roundMatches[] = $key;
                            $e1['opp'][] = $eAlt['p']['id'];
                            $eAlt['opp'][] = $e1['p']['id'];
                            $usedU[$e1['p']['id']] = 1;
                            $usedU[$eAlt['p']['id']] = 1;
                            $swapped = true;
                            break;
                        }
                        if ($swapped) {
                            continue;
                        }
                    }
                    $key = "sw_r{$roundNum}_p" . count($roundMatches);
                    $matches[] = self::makeMatch(
                        $roundNum, count($roundMatches), 'swiss', null,
                        $e1['p']['id'], $e1['p']['name'], $e2['p']['id'], $e2['p']['name'],
                        $scoreTarget, $key
                    );
                    $roundMatches[] = $key;
                    $e1['opp'][] = $e2['p']['id'];
                    $e2['opp'][] = $e1['p']['id'];
                }
            }
        }

        return compact('matches', 'rounds');
    }

    // ─── Group + Playoff ─────────────────────────────────────────────────────

    private static function groupPlayoff(array $participants, $format, $groupCount, $advancing, $scoreTarget): array
    {
        $matches = [];
        $rounds = [];
        $groupsOut = [];
        $count = count($participants);
        if ($count < 2) {
            return compact('matches', 'rounds', 'groupsOut');
        }

        $groupCount = max(1, (int) ($groupCount ?? 2));
        $advancing = max(1, (int) ($advancing ?? 1));

        $shuffled = self::shuffle($participants);
        $actualGroups = min($groupCount, $count);
        $base = intdiv($count, $actualGroups);
        $rem = $count % $actualGroups;

        $groupParts = [];
        $idx = 0;
        for ($g = 0; $g < $actualGroups; $g++) {
            $size = $base + ($g < $rem ? 1 : 0);
            $groupParts[$g] = array_slice($shuffled, $idx, $size);
            $idx += $size;
        }

        $roundCounter = 0;
        $roundExists = [];
        for ($g = 0; $g < $actualGroups; $g++) {
            $group = $groupParts[$g];
            $gc = count($group);
            $isOdd = $gc % 2 !== 0;
            $arr = $group;
            if ($isOdd) {
                $arr[] = null;
            }
            $n = count($arr);
            $totalRounds = $n - 1;
            $perRound = intdiv($n, 2);

            for ($r = 0; $r < $totalRounds; $r++) {
                $roundCounter++;
                if (!isset($roundExists[$roundCounter])) {
                    $rounds[] = ['round_number' => $roundCounter, 'bracket_type' => 'group', 'name' => 'Group ' . chr(65 + $g) . ' - Round ' . ($r + 1)];
                    $roundExists[$roundCounter] = true;
                }
                for ($pos = 0; $pos < $perRound; $pos++) {
                    $p1 = $arr[$pos];
                    $p2 = $arr[$n - 1 - $pos];
                    if ($p1 === null || $p2 === null || $p1['id'] === $p2['id']) {
                        continue;
                    }
                    $key = "gp_g{$g}_r{$roundCounter}_p{$pos}";
                    $matches[] = self::makeMatch(
                        $roundCounter, $pos, 'group', $g + 1,
                        $p1['id'], $p1['name'], $p2['id'], $p2['name'],
                        $scoreTarget, $key
                    );
                }
                $fixed = $arr[0];
                $rest = array_slice($arr, 1);
                $last = array_pop($rest);
                array_unshift($rest, $last);
                $arr[0] = $fixed;
                for ($i = 1; $i < $n; $i++) {
                    $arr[$i] = $rest[$i - 1];
                }
            }
            $groupsOut[] = [
                'name' => 'Group ' . chr(65 + $g),
                'participant_ids' => array_map(fn ($p) => $p['id'], $group),
            ];
        }

        // Playoff single elimination among advancing placeholders
        $advTotal = $actualGroups * $advancing;
        if ($advTotal >= 2) {
            $playoffSize = self::nextPow2($advTotal);
            $real = [];
            for ($g = 0; $g < $actualGroups; $g++) {
                for ($a = 0; $a < $advancing; $a++) {
                    $advIdx = $g * $advancing + $a;
                    if ($advIdx < $playoffSize) {
                        $real[] = ['name' => 'Group ' . chr(65 + $g) . ' #' . ($a + 1)];
                    }
                }
            }
            $current = self::interleave($real, $playoffSize);
            $playoffTotalRounds = (int) log($playoffSize, 2);
            for ($r = 0; $r < $playoffTotalRounds; $r++) {
                $roundNum = ++$roundCounter;
                $name = $r === $playoffTotalRounds - 1 ? 'Playoff Final' : ($r === $playoffTotalRounds - 2 ? 'Playoff Semi-Finals' : "Playoff Round " . ($r + 1));
                $rounds[] = ['round_number' => $roundNum, 'bracket_type' => 'main', 'name' => $name];
                $next = [];
                $mp = 0;
                for ($pos = 0; $pos < count($current); $pos += 2) {
                    $a = $current[$pos];
                    $b = $current[$pos + 1] ?? null;
                    if ($a === null && $b === null) {
                        $next[] = null;
                        continue;
                    }
                    $key = "gp_po_r{$roundNum}_p{$mp}";
                    $matches[] = self::makeMatch(
                        $roundNum, $mp, 'main', null,
                        null, $a['name'] ?? null,
                        null, $b['name'] ?? null,
                        $scoreTarget, $key
                    );
                    $next[] = ['match' => $key];
                    $mp++;
                }
                $current = $next;
            }
            self::linkRoundsByType($matches, 'main');
        }

        return ['matches' => $matches, 'rounds' => $rounds, 'groups' => $groupsOut];
    }

    /**
     * Generate AND persist a full bracket for a tournament (DB write).
     * Assigns groups for group_playoff, creates rounds + matches, resolves
     * FK links, propagates initial byes, and marks the tournament ongoing.
     */
    public static function build(Tournament $t): void
    {
        $approved = $t->participants()->where('status', 'approved')->orderBy('seed')->get();

        if ($t->type === 'group_playoff') {
            $list = $approved->all();
            $gc = max(2, (int) $t->group_count);
            foreach ($list as $idx => $p) {
                $p->group_number = intdiv($idx, (int) ceil(count($list) / $gc)) + 1;
                if ($p->group_number > $gc) {
                    $p->group_number = $gc;
                }
                $p->save();
            }
            $approved = $t->participants()->where('status', 'approved')->orderBy('seed')->get();
        }

        $participants = $approved->map(fn ($p) => [
            'id' => $p->id,
            'name' => $p->name,
            'seed' => $p->seed,
            'group_number' => $p->group_number,
        ])->all();

        $spec = self::generate($t, $participants);

        DB::transaction(function () use ($t, $spec) {
            MatchModel::where('tournament_id', $t->id)->delete();
            Round::where('tournament_id', $t->id)->delete();

            foreach ($spec['rounds'] as $r) {
                Round::create([
                    'tournament_id' => $t->id,
                    'round_number' => $r['round_number'],
                    'bracket_type' => $r['bracket_type'],
                    'name' => $r['name'],
                ]);
            }

            $keyToId = [];
            foreach ($spec['matches'] as $m) {
                $model = MatchModel::create([
                    'tournament_id' => $t->id,
                    'round' => $m['round'],
                    'position' => $m['position'],
                    'bracket_type' => $m['bracket_type'],
                    'group_number' => $m['group_number'] ?? null,
                    'player1_id' => $m['player1_id'] ?? null,
                    'player2_id' => $m['player2_id'] ?? null,
                    'player1_name' => $m['player1_name'] ?? null,
                    'player2_name' => $m['player2_name'] ?? null,
                    'score1' => $m['score1'],
                    'score2' => $m['score2'],
                    'winner_id' => $m['winner_id'] ?? null,
                    'status' => $m['status'],
                    'next_match_slot' => $m['next_match_slot'] ?? null,
                    'loser_next_match_slot' => $m['loser_next_match_slot'] ?? null,
                    'bye_slot' => $m['bye_slot'] ?? null,
                ]);
                $keyToId[$m['key']] = $model->id;
            }

            foreach ($spec['matches'] as $m) {
                if (!isset($keyToId[$m['key']])) {
                    continue;
                }
                $updates = [];
                if (!empty($m['next_match_key'])) {
                    $updates['next_match_id'] = $keyToId[$m['next_match_key']] ?? null;
                }
                if (!empty($m['loser_next_match_key'])) {
                    $updates['loser_next_match_id'] = $keyToId[$m['loser_next_match_key']] ?? null;
                }
                if (!empty($updates)) {
                    MatchModel::where('id', $keyToId[$m['key']])->update($updates);
                }
            }
        });

        self::propagateWinners($t);
        $t->update(['status' => 'ongoing', 'current_participants' => $approved->count()]);
    }

    /**
     * Propagate completed-match results through the bracket: fill downstream
     * slots with winners/losers and auto-complete permanently-empty (bye) slots.
     * Safe to call repeatedly; converges and stops.
     */
    public static function propagateWinners(Tournament $t): void
    {
        $changed = true;
        $guard = 0;
        while ($changed && $guard++ < 3000) {
            $changed = false;
            foreach ($t->matches()->get() as $m) {
                if ($m->status === 'completed' && $m->winner_id) {
                    if ($m->next_match_id) {
                        $nm = MatchModel::find($m->next_match_id);
                        if ($nm && $nm->status !== 'completed') {
                            $slot = $m->next_match_slot;
                            if ($slot === 0 && $nm->player1_id === null) {
                                $nm->player1_id = $m->winner_id;
                                $nm->player1_name = $m->winnerName();
                                $nm->save();
                                $changed = true;
                            } elseif ($slot === 1 && $nm->player2_id === null) {
                                $nm->player2_id = $m->winner_id;
                                $nm->player2_name = $m->winnerName();
                                $nm->save();
                                $changed = true;
                            }
                        }
                    }
                    if ($m->loser_next_match_id) {
                        $ln = MatchModel::find($m->loser_next_match_id);
                        if ($ln && $ln->status !== 'completed') {
                            $slot = $m->loser_next_match_slot;
                            $loser = ($m->winner_id == $m->player1_id) ? $m->player2_id : $m->player1_id;
                            $loserName = ($m->winner_id == $m->player1_id) ? $m->player2_name : $m->player1_name;
                            if ($slot === 0 && $ln->player1_id === null) {
                                $ln->player1_id = $loser;
                                $ln->player1_name = $loserName;
                                $ln->save();
                                $changed = true;
                            } elseif ($slot === 1 && $ln->player2_id === null) {
                                $ln->player2_id = $loser;
                                $ln->player2_name = $loserName;
                                $ln->save();
                                $changed = true;
                            }
                        }
                    }
                }
                // Auto-complete a match whose permanently-empty slot (bye) is now the only gap
                if ($m->status !== 'completed' && $m->bye_slot !== null) {
                    if ($m->bye_slot === 0 && $m->player1_id === null && $m->player2_id !== null) {
                        $m->winner_id = $m->player2_id;
                        $m->status = 'completed';
                        $m->save();
                        $changed = true;
                    } elseif ($m->bye_slot === 1 && $m->player2_id === null && $m->player1_id !== null) {
                        $m->winner_id = $m->player1_id;
                        $m->status = 'completed';
                        $m->save();
                        $changed = true;
                    }
                }
            }
        }
    }
}
