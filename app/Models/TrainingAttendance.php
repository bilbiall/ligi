<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrainingAttendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'training_session_id',
        'user_id',
        'attended',
        'pace',
        'shooting',
        'passing',
        'dribbling',
        'defending',
        'physicality',
        'coach_note',
    ];

    protected function casts(): array
    {
        return [
            'attended' => 'boolean',
            'pace' => 'integer',
            'shooting' => 'integer',
            'passing' => 'integer',
            'dribbling' => 'integer',
            'defending' => 'integer',
            'physicality' => 'integer',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class, 'training_session_id');
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
