<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlayerCampaignProgress extends Model
{
    protected $table = 'player_campaign_progress';

    protected $primaryKey = 'player_id';

    public $incrementing = false;

    protected $keyType = 'string';

    public const CREATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'player_id',
        'highest_unlocked_stage',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'highest_unlocked_stage' => 'integer',
            'updated_at' => 'datetime',
        ];
    }
}
