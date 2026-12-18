<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConfigRelease extends Model
{
    protected $table = 'config_releases';

    protected $primaryKey = 'version';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'changelog',
        'manifest_hash',
        'total_assets_count',
        'total_assets_bytes',
        'snapshot_json',
        'published_by',
        'published_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'total_assets_count' => 'integer',
            'total_assets_bytes' => 'integer',
            'snapshot_json' => 'array',
            'published_at' => 'datetime',
        ];
    }
}
