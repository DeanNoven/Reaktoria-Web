<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

class AppSetting extends Model
{
    protected $table = 'app_settings';

    protected $primaryKey = 'id';

    public $incrementing = false;

    public const CREATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'id',
        'maintenance_mode',
        'maintenance_message',
        'min_client_version',
        'announcement_text',
        'admin_access_code_hash',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'admin_access_code_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'maintenance_mode' => 'boolean',
            'updated_at' => 'datetime',
        ];
    }

    public static function current(): self
    {
        return self::query()->firstOrCreate(
            ['id' => 1],
            [
                'maintenance_mode' => false,
                'maintenance_message' => '',
                'min_client_version' => '1.0.0',
                'announcement_text' => '',
                'admin_access_code_hash' => Hash::make((string) config('services.reactoria.default_admin_code', '0903')),
            ]
        );
    }

    public function verifyAdminCode(string $code): bool
    {
        if (! $this->admin_access_code_hash) {
            $default = (string) config('services.reactoria.default_admin_code', '0903');
            if (! hash_equals($default, $code)) {
                return false;
            }

            $this->admin_access_code_hash = Hash::make($code);
            $this->save();

            return true;
        }

        return Hash::check($code, $this->admin_access_code_hash);
    }

    public function updateAdminCode(string $newCode): void
    {
        $this->admin_access_code_hash = Hash::make($newCode);
        $this->save();
    }
}
