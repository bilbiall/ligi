<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TeamMatch extends Model
{
    use HasFactory;

    public const CATEGORY_FRIENDLY = 'friendly';
    public const CATEGORY_LEAGUE = 'league';

    public const CATEGORIES = [
        self::CATEGORY_FRIENDLY,
        self::CATEGORY_LEAGUE,
    ];

    protected $table = 'matches';

    protected $fillable = [
        'opponent',
        'match_date',
        'location',
        'category',
        'formation',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'match_date' => 'datetime',
        ];
    }

    public function players(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'match_player', 'team_match_id', 'user_id')
            ->withPivot(['goals', 'assists', 'yellow_cards', 'red_cards', 'minutes_played', 'clean_sheet', 'is_starter'])
            ->withTimestamps();
    }

    public function events(): HasMany
    {
        return $this->hasMany(MatchEvent::class, 'team_match_id');
    }

}
