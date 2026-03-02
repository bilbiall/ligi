<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MatchEvent extends Model
{
    use HasFactory;

    public const TEAM_OUR = 'our';
    public const TEAM_OPPONENT = 'opponent';

    public const TYPE_GOAL = 'goal';
    public const TYPE_PENALTY = 'penalty';
    public const TYPE_FOUL = 'foul';
    public const TYPE_YELLOW_CARD = 'yellow_card';
    public const TYPE_RED_CARD = 'red_card';

    public const EVENT_TYPES = [
        self::TYPE_GOAL,
        self::TYPE_PENALTY,
        self::TYPE_FOUL,
        self::TYPE_YELLOW_CARD,
        self::TYPE_RED_CARD,
    ];

    protected $fillable = [
        'team_match_id',
        'team_side',
        'event_type',
        'minute',
        'user_id',
        'player_name',
        'details',
    ];

    protected function casts(): array
    {
        return [
            'minute' => 'integer',
        ];
    }

    public function match(): BelongsTo
    {
        return $this->belongsTo(TeamMatch::class, 'team_match_id');
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
