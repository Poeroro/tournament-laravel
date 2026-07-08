<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tournament extends Model
{
    protected $fillable = [
        'name', 'description', 'type', 'status', 'format', 'score_target',
        'max_participants', 'current_participants', 'group_count',
        'advancing_per_group', 'swiss_rounds', 'start_date', 'end_date',
        'venue', 'rules',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'score_target' => 'integer',
        'max_participants' => 'integer',
        'current_participants' => 'integer',
        'group_count' => 'integer',
        'advancing_per_group' => 'integer',
        'swiss_rounds' => 'integer',
    ];

    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class);
    }

    public function matches(): HasMany
    {
        return $this->hasMany(\App\Models\TournamentMatch::class);
    }

    public function rounds(): HasMany
    {
        return $this->hasMany(Round::class)->orderBy('round_number');
    }

    public function approvedParticipants(): HasMany
    {
        return $this->hasMany(Participant::class)->where('status', 'approved');
    }

    public static function typeLabels(): array
    {
        return [
            'single_elimination' => 'Single Elimination',
            'double_elimination' => 'Double Elimination',
            'round_robin' => 'Round Robin',
            'swiss' => 'Swiss',
            'group_playoff' => 'Group + Playoff',
        ];
    }

    public static function statusLabels(): array
    {
        return [
            'draft' => 'Draft',
            'registration' => 'Registration',
            'ongoing' => 'Ongoing',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
        ];
    }

    public static function formatLabels(): array
    {
        return ['bo1' => 'Best of 1', 'bo3' => 'Best of 3', 'bo5' => 'Best of 5'];
    }

    public function typeLabel(): string
    {
        return self::typeLabels()[$this->type] ?? $this->type;
    }

    public function statusLabel(): string
    {
        return self::statusLabels()[$this->status] ?? $this->status;
    }

    public function formatLabel(): string
    {
        return self::formatLabels()[$this->format] ?? $this->format;
    }
}
