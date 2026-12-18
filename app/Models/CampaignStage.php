<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CampaignStage extends Model
{
    protected $table = 'campaign_stages';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    public const CREATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'id',
        'stage_number',
        'title',
        'location',
        'map_u',
        'map_v',
        'enemy_summary',
        'hp_scale',
        'damage_scale',
        'reward_label',
        'chemistry_hint',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stage_number' => 'integer',
            'map_u' => 'float',
            'map_v' => 'float',
            'hp_scale' => 'float',
            'damage_scale' => 'float',
            'is_active' => 'boolean',
            'updated_at' => 'datetime',
        ];
    }
}
