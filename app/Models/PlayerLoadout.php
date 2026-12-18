<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlayerLoadout extends Model
{
    protected $table = 'player_loadouts';

    protected $primaryKey = 'player_id';

    public $incrementing = false;

    protected $keyType = 'string';

    public const CREATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'player_id',
        'slot_0_weapon_id',
        'slot_1_weapon_id',
        'active_slot',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'active_slot' => 'integer',
            'updated_at' => 'datetime',
        ];
    }
}
