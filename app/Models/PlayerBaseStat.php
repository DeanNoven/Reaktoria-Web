<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlayerBaseStat extends Model
{
    protected $table = 'player_base_stats';

    protected $primaryKey = 'id';

    public $incrementing = false;

    public const CREATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'id',
        'max_health',
        'base_attack_power',
        'attack_reach',
        'walk_speed',
        'sprint_speed',
        'jump_velocity',
        'dodge_speed',
        'dodge_duration',
        'dodge_cooldown',
        'gun_max_ammo',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'max_health' => 'float',
            'base_attack_power' => 'float',
            'attack_reach' => 'float',
            'walk_speed' => 'float',
            'sprint_speed' => 'float',
            'jump_velocity' => 'float',
            'dodge_speed' => 'float',
            'dodge_duration' => 'float',
            'dodge_cooldown' => 'float',
            'gun_max_ammo' => 'integer',
            'updated_at' => 'datetime',
        ];
    }

    public static function current(): self
    {
        return self::query()->firstOrCreate(
            ['id' => 1],
            [
                'max_health' => 100.0,
                'base_attack_power' => 45.0,
                'attack_reach' => 2.0,
                'walk_speed' => 5.0,
                'sprint_speed' => 8.5,
                'jump_velocity' => 7.0,
                'dodge_speed' => 10.0,
                'dodge_duration' => 0.65,
                'dodge_cooldown' => 0.5,
                'gun_max_ammo' => 10,
            ]
        );
    }
}
