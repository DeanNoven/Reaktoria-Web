<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\CampaignStage;
use App\Models\ConfigRelease;
use App\Models\Golem;
use App\Models\PlayerBaseStat;
use App\Models\Weapon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ConfigReleaseService
{
    public const CACHE_KEY_LATEST_BOOTSTRAP = 'reactoria:bootstrap:latest';

    /**
     * Build the full config + assets snapshot matching the Godot /api/v1/bootstrap contract.
     *
     * @return array{
     *     assets: list<array<string, mixed>>,
     *     config: array<string, mixed>,
     *     manifest_hash: string,
     *     total_assets_count: int,
     *     total_assets_bytes: int
     * }
     */
    public function buildSnapshotData(): array
    {
        $assetsRows = DB::table('game_assets')
            ->where('is_active', true)
            ->orderBy('load_order')
            ->get();

        $assetKeysById = [];
        $assets = [];
        $totalBytes = 0;

        foreach ($assetsRows as $asset) {
            $assetKeysById[$asset->id] = $asset->asset_key;
            $size = (int) $asset->file_size_bytes;
            $totalBytes += $size;

            $assets[] = [
                'asset_key' => $asset->asset_key,
                'asset_kind' => $asset->asset_kind,
                'category' => $asset->category,
                'storage_path' => $asset->storage_path,
                'sha256_hash' => $asset->sha256_hash,
                'file_size_bytes' => $size,
                'platform_target' => $asset->platform_target,
                'is_required_on_boot' => (bool) $asset->is_required_on_boot,
                'load_order' => (int) $asset->load_order,
                'version' => (int) $asset->version,
            ];
        }

        $baseStats = PlayerBaseStat::current();

        $golems = Golem::query()
            ->where('is_active', true)
            ->orderBy('element_code')
            ->get()
            ->map(fn (Golem $g): array => [
                'id' => $g->id,
                'element_code' => $g->element_code,
                'title' => $g->title,
                'element_color_hex' => $g->element_color_hex,
                'max_health' => $g->max_health,
                'attack_damage' => $g->attack_damage,
                'attack_cooldown' => $g->attack_cooldown,
                'attack_range' => $g->attack_range,
                'detection_range' => $g->detection_range,
                'patrol_range' => $g->patrol_range,
                'special_attack_damage' => $g->special_attack_damage,
                'special_attack_cooldown' => $g->special_attack_cooldown,
                'special_attack_range' => $g->special_attack_range,
                'walk_speed' => $g->walk_speed,
                'chase_speed' => $g->chase_speed,
                'rotation_speed' => $g->rotation_speed,
                'spawn_x' => $g->spawn_x,
                'spawn_y' => $g->spawn_y,
                'spawn_z' => $g->spawn_z,
                'fallback_scene_path' => $g->fallback_scene_path,
                'model_asset_key' => $g->model_asset_id ? ($assetKeysById[$g->model_asset_id] ?? '') : '',
                'special_asset_key' => $g->special_asset_id ? ($assetKeysById[$g->special_asset_id] ?? '') : '',
            ])
            ->values()
            ->all();

        $elements = DB::table('elements')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (object $el): array => [
                'symbol' => $el->symbol,
                'name' => $el->name,
                'description' => $el->description,
                'is_starter' => (bool) $el->is_starter,
                'atomic_number' => (int) $el->atomic_number,
                'relative_atomic_mass' => (float) $el->relative_atomic_mass,
                'proton' => (int) $el->proton,
                'electron' => (int) $el->electron,
                'neutron' => (int) $el->neutron,
                'electron_configuration' => $el->electron_configuration,
                'phase' => $el->phase,
                'melting_point' => (float) $el->melting_point,
                'boiling_point' => (float) $el->boiling_point,
                'density' => (float) $el->density,
                'color_hex' => $el->color_hex,
                'fallback_res_path' => $el->fallback_res_path,
                'icon_asset_key' => $el->icon_asset_id ? ($assetKeysById[$el->icon_asset_id] ?? '') : '',
            ])
            ->values()
            ->all();

        $weaponElementsMap = DB::table('weapon_elements')
            ->get()
            ->groupBy('weapon_id');

        $weaponAudioMap = DB::table('weapon_audio_assets')
            ->get()
            ->groupBy('weapon_id');

        $weapons = Weapon::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(function (Weapon $w) use ($weaponElementsMap, $weaponAudioMap, $assetKeysById): array {
                $audioAssets = [];
                foreach ($weaponAudioMap->get($w->id, collect()) as $row) {
                    if (isset($assetKeysById[$row->audio_asset_id])) {
                        $audioAssets[$row->sound_slot] = [
                            'asset_key' => $assetKeysById[$row->audio_asset_id],
                            'playback_speed' => (float) $row->playback_speed,
                        ];
                    }
                }

                return [
                    'id' => $w->id,
                    'weapon_type' => $w->weapon_type,
                    'name' => $w->name,
                    'formula' => $w->formula,
                    'description' => $w->description,
                    'chem_class' => $w->chem_class,
                    'status_effect_id' => $w->status_effect_id,
                    'status_duration' => $w->status_duration,
                    'status_dps' => $w->status_dps,
                    'base_damage_mult' => $w->base_damage_mult,
                    'color_hex' => $w->color_hex,
                    'trail_color_hex' => $w->trail_color_hex,
                    'particle_color_hex' => $w->particle_color_hex,
                    'fallback_scene_path' => $w->fallback_scene_path,
                    'bone_attachment' => $w->bone_attachment,
                    'elements' => $weaponElementsMap->get($w->id, collect())->pluck('element_symbol')->values()->all(),
                    'model_asset_key' => $w->model_asset_id ? ($assetKeysById[$w->model_asset_id] ?? '') : '',
                    'audio_assets' => (object) $audioAssets,
                ];
            })
            ->values()
            ->all();

        $matchups = [];
        foreach (DB::table('element_matchups')->get() as $row) {
            $matchups[$row->chem_class][$row->golem_element] = (float) $row->damage_multiplier;
        }

        $chainReactions = DB::table('chain_reactions')
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->map(fn (object $rx): array => [
                'primer_status_id' => $rx->primer_status_id,
                'incoming_chem_class' => $rx->incoming_chem_class,
                'reaction_name' => $rx->reaction_name,
                'bonus_damage' => (float) $rx->bonus_damage,
                'damage_multiplier' => (float) $rx->damage_multiplier,
                'aoe_radius' => (float) $rx->aoe_radius,
                'causes_stagger' => (bool) $rx->causes_stagger,
                'keep_status_id' => $rx->keep_status_id ?? '',
                'color_hex' => $rx->color_hex,
            ])
            ->values()
            ->all();

        $stageEnemiesMap = DB::table('stage_enemies')
            ->orderBy('spawn_order')
            ->get()
            ->groupBy('stage_id');

        $stageRewardsMap = DB::table('stage_element_rewards')
            ->get()
            ->groupBy('stage_id');

        $campaignStages = CampaignStage::query()
            ->where('is_active', true)
            ->orderBy('stage_number')
            ->get()
            ->map(fn (CampaignStage $st): array => [
                'id' => $st->id,
                'stage_number' => $st->stage_number,
                'title' => $st->title,
                'location' => $st->location,
                'map_u' => $st->map_u,
                'map_v' => $st->map_v,
                'enemy_nodes' => $stageEnemiesMap->get($st->id, collect())->pluck('golem_id')->values()->all(),
                'enemy_summary' => $st->enemy_summary,
                'hp_scale' => $st->hp_scale,
                'damage_scale' => $st->damage_scale,
                'unlock_elements' => $stageRewardsMap->get($st->id, collect())->pluck('element_symbol')->values()->all(),
                'reward_label' => $st->reward_label,
                'chemistry_hint' => $st->chemistry_hint,
            ])
            ->values()
            ->all();

        $achievements = DB::table('achievements')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (object $ach): array => [
                'id' => $ach->id,
                'title' => $ach->title,
                'description' => $ach->description,
                'category' => $ach->category,
                'target_value' => (int) $ach->target_value,
                'tracking_type' => $ach->tracking_type,
                'tracking_key' => $ach->tracking_key,
                'is_secret' => (bool) $ach->is_secret,
                'color_hex' => $ach->color_hex,
            ])
            ->values()
            ->all();

        $profileTitles = DB::table('profile_titles')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (object $t): array => ['label' => $t->label])
            ->values()
            ->all();

        $profileEmblems = DB::table('profile_emblems')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (object $e): array => [
                'id' => $e->id,
                'label' => $e->label,
                'element_symbol' => $e->element_symbol,
                'fallback_res_path' => $e->fallback_res_path,
                'icon_asset_key' => $e->icon_asset_id ? ($assetKeysById[$e->icon_asset_id] ?? '') : '',
                'color_hex' => $e->color_hex,
            ])
            ->values()
            ->all();

        $manifestHash = hash('sha256', json_encode($assets, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '[]');

        return [
            'assets' => $assets,
            'config' => [
                'player_base_stats' => [
                    'max_health' => $baseStats->max_health,
                    'base_attack_power' => $baseStats->base_attack_power,
                    'attack_reach' => $baseStats->attack_reach,
                    'walk_speed' => $baseStats->walk_speed,
                    'sprint_speed' => $baseStats->sprint_speed,
                    'jump_velocity' => $baseStats->jump_velocity,
                    'dodge_speed' => $baseStats->dodge_speed,
                    'dodge_duration' => $baseStats->dodge_duration,
                    'dodge_cooldown' => $baseStats->dodge_cooldown,
                    'gun_max_ammo' => $baseStats->gun_max_ammo,
                ],
                'golems' => $golems,
                'elements' => $elements,
                'weapons' => $weapons,
                'element_matchups' => (object) $matchups,
                'chain_reactions' => $chainReactions,
                'campaign_stages' => $campaignStages,
                'achievements' => $achievements,
                'profile_titles' => $profileTitles,
                'profile_emblems' => $profileEmblems,
            ],
            'manifest_hash' => $manifestHash,
            'total_assets_count' => count($assets),
            'total_assets_bytes' => $totalBytes,
        ];
    }

    public function publish(string $changelog = 'Published from Admin Panel'): ConfigRelease
    {
        $snapshot = $this->buildSnapshotData();

        $release = ConfigRelease::query()->create([
            'changelog' => $changelog,
            'manifest_hash' => $snapshot['manifest_hash'],
            'total_assets_count' => $snapshot['total_assets_count'],
            'total_assets_bytes' => $snapshot['total_assets_bytes'],
            'snapshot_json' => [
                'assets' => $snapshot['assets'],
                'config' => $snapshot['config'],
            ],
            'published_at' => now(),
        ]);

        Cache::forget(self::CACHE_KEY_LATEST_BOOTSTRAP);

        return $release;
    }

    /**
     * Return the latest published bootstrap response (or live-built snapshot if none published yet).
     *
     * @return array<string, mixed>
     */
    public function getBootstrapPayload(string $platform = 'desktop'): array
    {
        $settings = AppSetting::current();
        $latestRelease = Cache::remember(
            self::CACHE_KEY_LATEST_BOOTSTRAP,
            now()->addMinutes(5),
            fn (): ?ConfigRelease => ConfigRelease::query()->orderByDesc('version')->first()
        );

        if ($latestRelease) {
            $snapshot = $latestRelease->snapshot_json;
            $assets = $this->filterAssetsByPlatform($snapshot['assets'] ?? [], $platform);
            $config = $snapshot['config'] ?? [];
            $version = $latestRelease->version;
            $manifestHash = $latestRelease->manifest_hash;
        } else {
            $live = $this->buildSnapshotData();
            $assets = $this->filterAssetsByPlatform($live['assets'], $platform);
            $config = $live['config'];
            $version = 0;
            $manifestHash = $live['manifest_hash'];
        }

        $storageBaseUrl = '';
        $supabaseUrl = (string) config('services.supabase.url');
        $bucket = (string) config('services.supabase.bucket', 'reactoria-assets');
        if ($supabaseUrl !== '') {
            $storageBaseUrl = "{$supabaseUrl}/storage/v1/object/public/{$bucket}/";
        }

        return [
            'config_version' => $version,
            'manifest_hash' => $manifestHash,
            'app' => [
                'maintenance_mode' => (bool) $settings->maintenance_mode,
                'maintenance_message' => (string) ($settings->maintenance_message ?? ''),
                'min_client_version' => (string) ($settings->min_client_version ?? '1.0.0'),
                'announcement_text' => (string) ($settings->announcement_text ?? ''),
            ],
            'storage_base_url' => $storageBaseUrl,
            'assets' => $assets,
            'config' => $config,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $assets
     * @return list<array<string, mixed>>
     */
    private function filterAssetsByPlatform(array $assets, string $platform): array
    {
        return array_values(array_filter(
            $assets,
            fn (array $item): bool => in_array($item['platform_target'] ?? 'all', ['all', $platform], true)
        ));
    }
}
