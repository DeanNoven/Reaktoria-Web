<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BattleRun extends Model
{
    protected $table = 'battle_runs';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'player_id',
        'mode',
        'stage_id',
        'result',
        'duration_sec',
        'damage_taken_count',
        'enemies_defeated',
        'total_enemies',
        'slot_0_weapon_id',
        'slot_1_weapon_id',
        'played_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duration_sec' => 'float',
            'damage_taken_count' => 'integer',
            'enemies_defeated' => 'integer',
            'total_enemies' => 'integer',
            'played_at' => 'datetime',
        ];
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_id');
    }
}
