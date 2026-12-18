<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\BattleRun;
use App\Models\CampaignStage;
use App\Models\ConfigRelease;
use App\Models\Golem;
use App\Models\Player;
use App\Models\PlayerBaseStat;
use App\Models\PlayerCampaignProgress;
use App\Models\Weapon;
use App\Services\ConfigReleaseService;
use Database\Seeders\ReactoriaSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminPanelController extends Controller
{
    public function index(Request $request): View
    {
        $tab = (string) $request->query('tab', 'players');
        if (! in_array($tab, ['players', 'golems', 'weapons', 'publish'], true)) {
            $tab = 'players';
        }

        $search = trim((string) $request->query('q', ''));
        $statusFilter = (string) $request->query('status', 'all');

        $playersQuery = Player::query()
            ->with(['campaignProgress', 'loadout'])
            ->withCount([
                'stageProgress as cleared_stages_count' => fn ($q) => $q->where('is_cleared', true),
                'battleRuns',
            ])
            ->orderByDesc('last_seen_at');

        if ($search !== '') {
            $playersQuery->where(function ($q) use ($search): void {
                $q->where('display_name', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%");
            });
        }

        if (in_array($statusFilter, ['active', 'banned'], true)) {
            $playersQuery->where('status', $statusFilter);
        }

        $players = $playersQuery->limit(50)->get();

        $selectedPlayerId = (string) $request->query('player', '');
        $selectedPlayer = null;
        $selectedPlayerDetail = null;

        if ($selectedPlayerId !== '') {
            $selectedPlayer = Player::query()
                ->with(['campaignProgress', 'stageProgress', 'loadout'])
                ->find($selectedPlayerId);
        } elseif ($players->isNotEmpty()) {
            $selectedPlayer = $players->first();
            $selectedPlayer->load(['stageProgress']);
        }

        if ($selectedPlayer) {
            $selectedPlayerDetail = [
                'unlocked_elements' => DB::table('player_unlocked_elements')
                    ->where('player_id', $selectedPlayer->id)
                    ->pluck('element_symbol')
                    ->all(),
                'crafted_weapons' => DB::table('player_achievement_sets')
                    ->where('player_id', $selectedPlayer->id)
                    ->where('set_key', 'crafted_weapons')
                    ->pluck('item_value')
                    ->all(),
                'achievements_count' => DB::table('player_achievements')
                    ->where('player_id', $selectedPlayer->id)
                    ->count(),
                'recent_runs' => BattleRun::query()
                    ->where('player_id', $selectedPlayer->id)
                    ->orderByDesc('played_at')
                    ->limit(8)
                    ->get(),
            ];
        }

        $golems = Golem::query()->orderBy('element_code')->get();
        $weapons = Weapon::query()->orderBy('sort_order')->get();
        $statusEffects = DB::table('status_effects')->orderBy('id')->get();
        $stages = CampaignStage::query()->orderBy('stage_number')->get();
        $baseStats = PlayerBaseStat::current();
        $appSettings = AppSetting::current();
        $releases = ConfigRelease::query()->orderByDesc('version')->limit(8)->get();

        $summary = [
            'players_total' => Player::query()->count(),
            'players_banned' => Player::query()->where('status', 'banned')->count(),
            'battle_runs_total' => BattleRun::query()->count(),
            'latest_config_version' => $releases->first()?->version ?? 0,
        ];

        return view('pages.admin.dashboard', [
            'tab' => $tab,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'players' => $players,
            'selectedPlayer' => $selectedPlayer,
            'selectedPlayerDetail' => $selectedPlayerDetail,
            'golems' => $golems,
            'weapons' => $weapons,
            'statusEffects' => $statusEffects,
            'stages' => $stages,
            'baseStats' => $baseStats,
            'appSettings' => $appSettings,
            'releases' => $releases,
            'summary' => $summary,
        ]);
    }

    public function seedDefaults(): RedirectResponse
    {
        app(ReactoriaSeeder::class)->run();
        ConfigReleaseService::invalidateCache();

        return redirect()
            ->route('admin.dashboard', ['tab' => 'golems'])
            ->with('status', 'Data default game REAKTORIA berhasil dimuat.');
    }

    public function updateGolem(Request $request, Golem $golem): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:64'],
            'max_health' => ['required', 'numeric', 'min:1', 'max:100000'],
            'attack_damage' => ['required', 'numeric', 'min:0', 'max:10000'],
            'special_attack_damage' => ['required', 'numeric', 'min:0', 'max:10000'],
            'detection_range' => ['required', 'numeric', 'min:1', 'max:100'],
            'attack_range' => ['required', 'numeric', 'min:0.5', 'max:30'],
            'patrol_range' => ['required', 'numeric', 'min:0', 'max:100'],
            'attack_cooldown' => ['required', 'numeric', 'min:0.1', 'max:30'],
            'special_attack_cooldown' => ['required', 'numeric', 'min:0.5', 'max:60'],
            'special_attack_range' => ['required', 'numeric', 'min:0.5', 'max:50'],
            'walk_speed' => ['required', 'numeric', 'min:0.1', 'max:30'],
            'chase_speed' => ['required', 'numeric', 'min:0.1', 'max:40'],
            'rotation_speed' => ['required', 'numeric', 'min:0.5', 'max:30'],
            'spawn_x' => ['required', 'numeric', 'min:-500', 'max:500'],
            'spawn_y' => ['required', 'numeric', 'min:-100', 'max:500'],
            'spawn_z' => ['required', 'numeric', 'min:-500', 'max:500'],
        ]);

        $before = $golem->toArray();
        $golem->update($validated);
        ConfigReleaseService::invalidateDraftCache();
        $this->logAudit('update', 'golem', $golem->id, $before, $golem->fresh()?->toArray());

        return redirect()
            ->route('admin.dashboard', ['tab' => 'golems'])
            ->with('status', "Golem {$golem->id} diperbarui. Klik Publish Config agar aktif di game.");
    }

    public function updateWeapon(Request $request, Weapon $weapon): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:64'],
            'base_damage_mult' => ['required', 'numeric', 'min:0.1', 'max:20'],
            'status_dps' => ['required', 'numeric', 'min:0', 'max:1000'],
            'status_duration' => ['required', 'numeric', 'min:0', 'max:60'],
            'status_effect_id' => ['nullable', 'string', 'max:24', Rule::exists('status_effects', 'id')],
        ]);

        $before = $weapon->toArray();
        $weapon->update($validated);
        ConfigReleaseService::invalidateDraftCache();
        $this->logAudit('update', 'weapon', $weapon->id, $before, $weapon->fresh()?->toArray());

        return redirect()
            ->route('admin.dashboard', ['tab' => 'weapons'])
            ->with('status', "Senjata {$weapon->name} diperbarui. Klik Publish Config agar aktif di game.");
    }

    public function updatePlayerStats(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'max_health' => ['required', 'numeric', 'min:10', 'max:10000'],
            'base_attack_power' => ['required', 'numeric', 'min:1', 'max:5000'],
            'attack_reach' => ['required', 'numeric', 'min:0.5', 'max:20'],
            'walk_speed' => ['required', 'numeric', 'min:0.5', 'max:30'],
            'sprint_speed' => ['required', 'numeric', 'min:1', 'max:40'],
            'jump_velocity' => ['required', 'numeric', 'min:1', 'max:30'],
            'dodge_speed' => ['required', 'numeric', 'min:1', 'max:40'],
            'dodge_duration' => ['required', 'numeric', 'min:0.1', 'max:5'],
            'dodge_cooldown' => ['required', 'numeric', 'min:0', 'max:10'],
            'gun_max_ammo' => ['required', 'integer', 'min:1', 'max:999'],
        ]);

        $stats = PlayerBaseStat::current();
        $before = $stats->toArray();
        $stats->update($validated);
        ConfigReleaseService::invalidateDraftCache();
        $this->logAudit('update', 'player_base_stats', '1', $before, $stats->fresh()?->toArray());

        return redirect()
            ->route('admin.dashboard', ['tab' => 'weapons'])
            ->with('status', 'Stat dasar player diperbarui. Klik Publish Config agar aktif di game.');
    }

    public function updateStage(Request $request, CampaignStage $stage): RedirectResponse
    {
        $validated = $request->validate([
            'hp_scale' => ['required', 'numeric', 'min:0.1', 'max:10'],
            'damage_scale' => ['required', 'numeric', 'min:0.1', 'max:10'],
            'enemy_summary' => ['required', 'string', 'max:120'],
        ]);

        $before = $stage->toArray();
        $stage->update($validated);
        ConfigReleaseService::invalidateDraftCache();
        $this->logAudit('update', 'campaign_stage', $stage->id, $before, $stage->fresh()?->toArray());

        return redirect()
            ->route('admin.dashboard', ['tab' => 'golems'])
            ->with('status', "Stage {$stage->stage_number} ({$stage->title}) diperbarui.");
    }

    public function updatePlayerStatus(Request $request, Player $player): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['active', 'banned'])],
            'ban_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $before = $player->only(['status', 'ban_reason']);

        DB::transaction(function () use ($player, $validated): void {
            $player->status = $validated['status'];
            $player->ban_reason = $validated['status'] === 'banned'
                ? ($validated['ban_reason'] ?: 'Dinonaktifkan oleh Admin')
                : null;
            $player->save();

            if ($player->isBanned()) {
                $player->tokens()->delete();
            }
        });

        $this->logAudit('moderate', 'player', $player->id, $before, $player->only(['status', 'ban_reason']));

        return redirect()
            ->route('admin.dashboard', ['tab' => 'players', 'player' => $player->id])
            ->with('status', "Status player {$player->display_name} diubah menjadi {$player->status}.");
    }

    public function resetPlayerProgress(Player $player): RedirectResponse
    {
        DB::transaction(function () use ($player): void {
            PlayerCampaignProgress::query()->updateOrCreate(
                ['player_id' => $player->id],
                ['highest_unlocked_stage' => 0]
            );

            DB::table('player_stage_progress')->where('player_id', $player->id)->delete();
            DB::table('player_unlocked_elements')->where('player_id', $player->id)->delete();

            $starters = DB::table('elements')->where('is_starter', true)->pluck('symbol');
            foreach ($starters as $symbol) {
                DB::table('player_unlocked_elements')->insert([
                    'player_id' => $player->id,
                    'element_symbol' => $symbol,
                    'unlocked_at' => now(),
                ]);
            }
        });

        $this->logAudit('reset', 'player_progress', $player->id, null, ['highest_unlocked_stage' => 0]);

        return redirect()
            ->route('admin.dashboard', ['tab' => 'players', 'player' => $player->id])
            ->with('status', "Progres campaign milik {$player->display_name} telah direset.");
    }

    public function publishConfig(Request $request, ConfigReleaseService $configReleaseService): RedirectResponse
    {
        $validated = $request->validate([
            'changelog' => ['nullable', 'string', 'max:500'],
        ]);

        $release = $configReleaseService->publish(
            trim((string) ($validated['changelog'] ?? '')) ?: 'Balancing update from Admin Panel'
        );

        $this->logAudit('publish', 'config_release', (string) $release->version, null, [
            'version' => $release->version,
            'changelog' => $release->changelog,
        ]);

        return redirect()
            ->route('admin.dashboard', ['tab' => 'publish'])
            ->with('status', "Konfigurasi berhasil dipublish sebagai Config Version #{$release->version}.");
    }

    public function updateAppSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'maintenance_mode' => ['nullable', 'boolean'],
            'maintenance_message' => ['nullable', 'string', 'max:500'],
            'min_client_version' => ['required', 'string', 'max:24'],
            'announcement_text' => ['nullable', 'string', 'max:500'],
        ]);

        $settings = AppSetting::current();
        $before = $settings->only(['maintenance_mode', 'maintenance_message', 'min_client_version', 'announcement_text']);

        $settings->update([
            'maintenance_mode' => $request->boolean('maintenance_mode'),
            'maintenance_message' => (string) ($validated['maintenance_message'] ?? ''),
            'min_client_version' => $validated['min_client_version'],
            'announcement_text' => (string) ($validated['announcement_text'] ?? ''),
        ]);
        ConfigReleaseService::invalidateAppSettingsCache();

        $this->logAudit('update', 'app_settings', '1', $before, $settings->only(['maintenance_mode', 'maintenance_message', 'min_client_version', 'announcement_text']));

        return redirect()
            ->route('admin.dashboard', ['tab' => 'publish'])
            ->with('status', 'Pengaturan aplikasi & mode maintenance diperbarui.');
    }

    public function updateAccessCode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_code' => ['required', 'string'],
            'new_code' => ['required', 'string', 'min:4', 'max:64', 'confirmed'],
        ]);

        $settings = AppSetting::current();

        if (! $settings->verifyAdminCode($validated['current_code'])) {
            return redirect()
                ->route('admin.dashboard', ['tab' => 'publish'])
                ->withErrors(['current_code' => 'Kode akses saat ini tidak sesuai.']);
        }

        $settings->updateAdminCode($validated['new_code']);
        $this->logAudit('update', 'admin_access_code', '1', null, ['changed_at' => now()->toIso8601String()]);

        return redirect()
            ->route('admin.dashboard', ['tab' => 'publish'])
            ->with('status', 'Kata sandi / kode akses Admin Panel berhasil diperbarui.');
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    private function logAudit(string $action, string $entityType, ?string $entityId, ?array $before, ?array $after): void
    {
        DB::table('admin_audit_logs')->insert([
            'admin_user_id' => null,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'before_json' => $before ? json_encode($before) : null,
            'after_json' => $after ? json_encode($after) : null,
            'created_at' => now(),
        ]);
    }
}
