<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TeamSettings extends Model
{
    protected $table = 'team_settings';

    protected $fillable = [
        'key',
        'value',
    ];

    /**
     * Get a setting value by key.
     */
    public static function getValue(string $key, ?string $default = null): ?string
    {
        $setting = static::where('key', $key)->first();
        return $setting?->value ?? $default;
    }

    /**
     * Set a setting value by key.
     */
    public static function setValue(string $key, ?string $value): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );
    }

    /**
     * Get all settings as an associative array.
     */
    public static function getAll(): array
    {
        return static::all()->pluck('value', 'key')->toArray();
    }
}

