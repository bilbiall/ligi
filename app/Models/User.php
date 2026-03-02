<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_COACH = 'coach';
    public const ROLE_PLAYER = 'player';
    public const LEADERSHIP_CAPTAIN = 'captain';
    public const LEADERSHIP_VICE_CAPTAIN = 'vice_captain';

    public const POSITIONS = [
        'GK', 'LB', 'LCB', 'CB', 'RCB', 'RB',
        'LWB', 'LDM', 'CDM', 'RDM', 'RWB',
        'LM', 'LCM', 'CM', 'RCM', 'RM',
        'LW', 'LAM', 'CAM', 'RAM', 'RW',
        'LF', 'CF', 'RF', 'ST',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'leadership_role',
        'is_active',
        'position',
        'playable_positions',
        'profile_image_path',
        'jersey_number',
        'date_of_birth',
        'height',
        'foot',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'date_of_birth' => 'date',
            'playable_positions' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function isCaptain(): bool
    {
        return $this->leadership_role === self::LEADERSHIP_CAPTAIN;
    }

    public function isViceCaptain(): bool
    {
        return $this->leadership_role === self::LEADERSHIP_VICE_CAPTAIN;
    }

    public function normalizedPlayablePositions(): array
    {
        $positions = collect($this->playable_positions ?? [])
            ->map(fn ($position) => strtoupper((string) $position))
            ->filter(fn ($position) => in_array($position, self::POSITIONS, true))
            ->values();

        if ($positions->isEmpty() && $this->position && in_array($this->position, self::POSITIONS, true)) {
            $positions = collect([$this->position]);
        }

        return $positions->all();
    }

    public function canPlayPosition(?string $position): bool
    {
        if (!$position) {
            return true;
        }

        return in_array($position, $this->normalizedPlayablePositions(), true);
    }

    public function profileImageUrl(): ?string
    {
        if (!$this->profile_image_path) {
            return null;
        }

        if (str_starts_with($this->profile_image_path, 'http://') || str_starts_with($this->profile_image_path, 'https://') || str_starts_with($this->profile_image_path, '/')) {
            return $this->profile_image_path;
        }

        return '/storage/'.ltrim($this->profile_image_path, '/');
    }

    public function matches(): BelongsToMany
    {
        return $this->belongsToMany(TeamMatch::class, 'match_player', 'user_id', 'team_match_id')
            ->withPivot(['goals', 'assists', 'yellow_cards', 'red_cards', 'minutes_played', 'clean_sheet', 'is_starter'])
            ->withTimestamps();
    }

    public function blogs(): HasMany
    {
        return $this->hasMany(Blog::class);
    }

    public function approvedBlogs(): HasMany
    {
        return $this->hasMany(Blog::class, 'approved_by');
    }

    public function teamSelection(): HasOne
    {
        return $this->hasOne(TeamSelection::class);
    }

    public function createdTrainingSessions(): HasMany
    {
        return $this->hasMany(TrainingSession::class, 'created_by');
    }

    public function trainingAttendances(): HasMany
    {
        return $this->hasMany(TrainingAttendance::class);
    }

    public function suspensionClearances(): HasMany
    {
        return $this->hasMany(SuspensionClearance::class);
    }

    public function issuedSuspensionClearances(): HasMany
    {
        return $this->hasMany(SuspensionClearance::class, 'cleared_by');
    }

    public function isCoachOrCaptain(): bool
    {
        return $this->role === self::ROLE_COACH
            || in_array($this->leadership_role, [self::LEADERSHIP_CAPTAIN, self::LEADERSHIP_VICE_CAPTAIN], true);
    }

    public function isPlayer(): bool
    {
        return $this->role === self::ROLE_PLAYER;
    }

    public function canPostBlogs(): bool
    {
        return in_array($this->role, [self::ROLE_PLAYER, self::ROLE_COACH], true);
    }

    public function isCoachOrAdmin(): bool
    {
        return in_array($this->role, [self::ROLE_COACH, 'admin'], true);
    }
}
