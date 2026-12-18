<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class Player extends Authenticatable
{
    use HasApiTokens, HasUuids;

    protected $table = 'players';

    public $incrementing = false;

    protected $keyType = 'string';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'device_id',
        'display_name',
        'emblem_id',
        'title',
        'status',
        'ban_reason',
        'last_seen_at',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'device_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    public function campaignProgress(): HasOne
    {
        return $this->hasOne(PlayerCampaignProgress::class, 'player_id');
    }

    public function stageProgress(): HasMany
    {
        return $this->hasMany(PlayerStageProgress::class, 'player_id');
    }

    public function loadout(): HasOne
    {
        return $this->hasOne(PlayerLoadout::class, 'player_id');
    }

    public function battleRuns(): HasMany
    {
        return $this->hasMany(BattleRun::class, 'player_id');
    }

    public function isBanned(): bool
    {
        return $this->status === 'banned';
    }
}
