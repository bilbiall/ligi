<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeamSelection extends Model
{
    use HasFactory;

    public const ROLE_STARTER = 'starter';
    public const ROLE_BENCH = 'bench';

    protected $fillable = [
        'user_id',
        'squad_role',
        'position_override',
        'pitch_x',
        'pitch_y',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'pitch_x' => 'float',
            'pitch_y' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
