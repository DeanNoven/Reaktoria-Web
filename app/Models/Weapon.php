<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Weapon extends Model
{
    protected $table = 'weapons';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    public const CREATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'id',
        'weapon_type',
        'name',
        'formula',
        'description',
        'chem_class',
        'status_effect_id',
        'status_duration',
        'status_dps',
        'base_damage_mult',
        'color_hex',
        'trail_color_hex',
        'particle_color_hex',
        'model_asset_id',
        'projectile_asset_id',
        'fallback_scene_path',
        'bone_attachment',
        'sort_order',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status_duration' => 'float',
            'status_dps' => 'float',
            'base_damage_mult' => 'float',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'updated_at' => 'datetime',
        ];
    }
}
