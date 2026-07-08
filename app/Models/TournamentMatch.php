<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TournamentMatch extends Model
{
    protected $table = 'matches';

    protected $fillable = [
        'tournament_id', 'round', 'position', 'bracket_type', 'group_number',
        'player1_id', 'player2_id', 'player1_name', 'player2_name',
        'score1', 'score2', 'winner_id', 'status', 'scheduled_at', 'venue',
        'next_match_id', 'next_match_slot', 'loser_next_match_id', 'loser_next_match_slot',
        'bye_slot', 'notes',
    ];

    protected $casts = [
        'round' => 'integer',
        'position' => 'integer',
        'group_number' => 'integer',
        'score1' => 'integer',
        'score2' => 'integer',
        'next_match_slot' => 'integer',
        'loser_next_match_slot' => 'integer',
        'bye_slot' => 'integer',
        'scheduled_at' => 'datetime',
    ];

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    public function nextMatch(): BelongsTo
    {
        return $this->belongsTo(self::class, 'next_match_id');
    }

    public function loserNextMatch(): BelongsTo
    {
        return $this->belongsTo(self::class, 'loser_next_match_id');
    }

    public function player1(): BelongsTo
    {
        return $this->belongsTo(Participant::class, 'player1_id');
    }

    public function player2(): BelongsTo
    {
        return $this->belongsTo(Participant::class, 'player2_id');
    }

    public function isComplete(): bool
    {
        return $this->status === 'completed';
    }

    public function winnerName(): ?string
    {
        if (!$this->winner_id) {
            return null;
        }
        if ($this->winner_id == $this->player1_id) {
            return $this->player1_name;
        }
        if ($this->winner_id == $this->player2_id) {
            return $this->player2_name;
        }
        return null;
    }
}
