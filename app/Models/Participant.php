<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Participant extends Model
{
    protected $fillable = [
        'tournament_id', 'name', 'seed', 'status', 'contact', 'group_number',
    ];

    protected $casts = [
        'seed' => 'integer',
        'group_number' => 'integer',
    ];

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    public static function statusLabels(): array
    {
        return [
            'pending' => 'Pending',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            'waitlisted' => 'Waitlisted',
        ];
    }
}
