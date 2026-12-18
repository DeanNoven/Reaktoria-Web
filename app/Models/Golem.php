<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Golem extends Model
{
    protected $table = 'golems';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    public const CREATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'id',
        'element_code',
        'element_name',
        'title',
        'element_color_hex',
        'max_health',
        'attack_damage',
        'attack_cooldown',
        'attack_range',
        'detection_range',
        'patrol_range',
        'special_attack_damage',
        'special_attack_cooldown',
        'special_attack_range',
        'walk_speed',
        'chase_speed',
        'rotation_speed',
        'spawn_x',
        'spawn_y',
        'spawn_z',
        'model_asset_id',
        'special_asset_id',
        'fallback_scene_path',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'element_code' => 'integer',
            'max_health' => 'float',
            'attack_damage' => 'float',
            'attack_cooldown' => 'float',
            'attack_range' => 'float',
            'detection_range' => 'float',
            'patrol_range' => 'float',
            'special_attack_damage' => 'float',
            'special_attack_cooldown' => 'float',
            'special_attack_range' => 'float',
            'walk_speed' => 'float',
            'chase_speed' => 'float',
            'rotation_speed' => 'float',
            'spawn_x' => 'float',
            'spawn_y' => 'float',
            'spawn_z' => 'float',
            'is_active' => 'boolean',
            'updated_at' => 'datetime',
        ];
    }
}
