<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlayerStageProgress extends Model
{
    protected $table = 'player_stage_progress';

    public $incrementing = false;

    public const CREATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'player_id',
        'stage_id',
        'is_cleared',
        'best_time_sec',
        'clear_count',
        'first_cleared_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_cleared' => 'boolean',
            'best_time_sec' => 'float',
            'clear_count' => 'integer',
            'first_cleared_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
