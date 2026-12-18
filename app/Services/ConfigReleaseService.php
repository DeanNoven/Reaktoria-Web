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

    public const CACHE_KEY_APP_SETTINGS = 'reactoria:bootstrap:app_settings';

    public const CACHE_KEY_STATIC_REFS = 'reactoria:static_refs';

    public static function invalidateCache(): void
    {
        Cache::forget(self::CACHE_KEY_LATEST_BOOTSTRAP);
        Cache::forget(self::CACHE_KEY_APP_SETTINGS);
        Cache::forget(self::CACHE_KEY_STATIC_REFS);
    }

    public static function invalidateAppSettingsCache(): void
    {
        Cache::forget(self::CACHE_KEY_APP_SETTINGS);
    }

    /**
     * Invalidate cached static refs and, if no published ConfigRelease exists yet (v0),
     * invalidate the cached live draft snapshot. Published releases (v1+) stay frozen
     * until an admin explicitly clicks Publish Config (Option B).
     */
    public static function invalidateDraftCache(): void
    {
        Cache::forget(self::CACHE_KEY_STATIC_REFS);

        $cached = Cache::get(self::CACHE_KEY_LATEST_BOOTSTRAP);
        if (is_array($cached) && (int) ($cached['config_version'] ?? 0) === 0) {
            Cache::forget(self::CACHE_KEY_LATEST_BOOTSTRAP);
        }
    }

    /**
     * Cached reference ID lists for fast API validation and progress sync without extra WAN roundtrips.
     *
     * @return array{
     *     weapons: list<string>,
     *     elements: list<string>,
     *     starter_elements: list<string>,
     *     campaign_stages: list<string>,
     *     achievements: list<string>,
     *     profile_emblems: list<string>,
     *     profile_titles: list<string>
     * }
     */
    public static function getStaticRefs(): array
    {
        $cached = Cache::get(self::CACHE_KEY_STATIC_REFS);
        if (is_array($cached) && ! empty($cached['weapons'])) {
            return $cached;
        }

        if (DB::connection()->getDriverName() === 'pgsql') {
            $row = DB::selectOne("
                SELECT json_build_object(
                    'weapons', COALESCE((SELECT json_agg(id) FROM weapons), '[]'::json),
                    'elements', COALESCE((SELECT json_agg(symbol) FROM elements), '[]'::json),
                    'starter_elements', COALESCE((SELECT json_agg(symbol) FROM elements WHERE is_starter = true), '[]'::json),
                    'campaign_stages', COALESCE((SELECT json_agg(id) FROM campaign_stages), '[]'::json),
                    'achievements', COALESCE((SELECT json_agg(id) FROM achievements), '[]'::json),
                    'profile_emblems', COALESCE((SELECT json_agg(id) FROM profile_emblems), '[]'::json),
                    'profile_titles', COALESCE((SELECT json_agg(label) FROM profile_titles), '[]'::json)
                ) AS payload
            ");
            $decoded = json_decode((string) ($row->payload ?? '{}'), true);
            $refs = [
                'weapons' => array_values($decoded['weapons'] ?? []),
                'elements' => array_values($decoded['elements'] ?? []),
                'starter_elements' => array_values($decoded['starter_elements'] ?? []),
                'campaign_stages' => array_values($decoded['campaign_stages'] ?? []),
                'achievements' => array_values($decoded['achievements'] ?? []),
                'profile_emblems' => array_values($decoded['profile_emblems'] ?? []),
                'profile_titles' => array_values($decoded['profile_titles'] ?? []),
            ];
        } else {
            $refs = [
                'weapons' => DB::table('weapons')->pluck('id')->values()->all(),
                'elements' => DB::table('elements')->pluck('symbol')->values()->all(),
                'starter_elements' => DB::table('elements')->where('is_starter', true)->pluck('symbol')->values()->all(),
                'campaign_stages' => DB::table('campaign_stages')->pluck('id')->values()->all(),
                'achievements' => DB::table('achievements')->pluck('id')->values()->all(),
                'profile_emblems' => DB::table('profile_emblems')->pluck('id')->values()->all(),
                'profile_titles' => DB::table('profile_titles')->pluck('label')->values()->all(),
            ];
        }

        if (! empty($refs['weapons'])) {
            Cache::put(self::CACHE_KEY_STATIC_REFS, $refs, now()->addMinutes(10));
        }

        return $refs;
    }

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
        if (DB::connection()->getDriverName() === 'pgsql') {
            return $this->buildSnapshotDataPgsql();
        }

        return $this->buildSnapshotDataEloquent();
    }

    /**
     * Single-roundtrip Postgres query that fetches all 15 configuration tables at once.
     *
     * @return array{
     *     assets: list<array<string, mixed>>,
     *     config: array<string, mixed>,
     *     manifest_hash: string,
     *     total_assets_count: int,
     *     total_assets_bytes: int
     * }
     */
    private function buildSnapshotDataPgsql(): array
    {
        $row = DB::selectOne("
            SELECT json_build_object(
                'game_assets', COALESCE((SELECT json_agg(t) FROM (SELECT id, asset_key, asset_kind, category, storage_path, sha256_hash, file_size_bytes, platform_target, is_required_on_boot, load_order, version FROM game_assets WHERE is_active = true ORDER BY load_order) t), '[]'::json),
                'player_base_stats', (SELECT row_to_json(t) FROM (SELECT max_health, base_attack_power, attack_reach, walk_speed, sprint_speed, jump_velocity, dodge_speed, dodge_duration, dodge_cooldown, gun_max_ammo FROM player_base_stats WHERE id = 1 LIMIT 1) t),
                'golems', COALESCE((SELECT json_agg(t) FROM (SELECT id, element_code, title, element_color_hex, max_health, attack_damage, attack_cooldown, attack_range, detection_range, patrol_range, special_attack_damage, special_attack_cooldown, special_attack_range, walk_speed, chase_speed, rotation_speed, spawn_x, spawn_y, spawn_z, fallback_scene_path, model_asset_id, special_asset_id FROM golems WHERE is_active = true ORDER BY element_code) t), '[]'::json),
                'elements', COALESCE((SELECT json_agg(t) FROM (SELECT symbol, name, description, is_starter, atomic_number, relative_atomic_mass, proton, electron, neutron, electron_configuration, phase, melting_point, boiling_point, density, color_hex, fallback_res_path, icon_asset_id FROM elements WHERE is_active = true ORDER BY sort_order) t), '[]'::json),
                'weapon_elements', COALESCE((SELECT json_agg(t) FROM (SELECT weapon_id, element_symbol FROM weapon_elements) t), '[]'::json),
                'weapon_audio_assets', COALESCE((SELECT json_agg(t) FROM (SELECT weapon_id, sound_slot, audio_asset_id, playback_speed FROM weapon_audio_assets) t), '[]'::json),
                'weapons', COALESCE((SELECT json_agg(t) FROM (SELECT id, weapon_type, name, formula, description, chem_class, status_effect_id, status_duration, status_dps, base_damage_mult, color_hex, trail_color_hex, particle_color_hex, fallback_scene_path, bone_attachment, model_asset_id FROM weapons WHERE is_active = true ORDER BY sort_order) t), '[]'::json),
                'element_matchups', COALESCE((SELECT json_agg(t) FROM (SELECT chem_class, golem_element, damage_multiplier FROM element_matchups) t), '[]'::json),
                'chain_reactions', COALESCE((SELECT json_agg(t) FROM (SELECT primer_status_id, incoming_chem_class, reaction_name, bonus_damage, damage_multiplier, aoe_radius, causes_stagger, keep_status_id, color_hex FROM chain_reactions WHERE is_active = true ORDER BY id) t), '[]'::json),
                'stage_enemies', COALESCE((SELECT json_agg(t) FROM (SELECT stage_id, golem_id FROM stage_enemies ORDER BY spawn_order) t), '[]'::json),
                'stage_element_rewards', COALESCE((SELECT json_agg(t) FROM (SELECT stage_id, element_symbol FROM stage_element_rewards) t), '[]'::json),
                'campaign_stages', COALESCE((SELECT json_agg(t) FROM (SELECT id, stage_number, title, location, map_u, map_v, enemy_summary, hp_scale, damage_scale, reward_label, chemistry_hint FROM campaign_stages WHERE is_active = true ORDER BY stage_number) t), '[]'::json),
                'achievements', COALESCE((SELECT json_agg(t) FROM (SELECT id, title, description, category, target_value, tracking_type, tracking_key, is_secret, color_hex FROM achievements WHERE is_active = true ORDER BY sort_order) t), '[]'::json),
                'profile_titles', COALESCE((SELECT json_agg(t) FROM (SELECT label FROM profile_titles WHERE is_active = true ORDER BY sort_order) t), '[]'::json),
                'profile_emblems', COALESCE((SELECT json_agg(t) FROM (SELECT id, label, element_symbol, fallback_res_path, icon_asset_id, color_hex FROM profile_emblems WHERE is_active = true ORDER BY sort_order) t), '[]'::json)
            ) AS payload
        ");

        $data = json_decode((string) ($row->payload ?? '{}'), true) ?: [];

        $assetKeysById = [];
        $assets = [];
        $totalBytes = 0;

        foreach ($data['game_assets'] ?? [] as $asset) {
            $assetKeysById[$asset['id']] = $asset['asset_key'];
            $size = (int) ($asset['file_size_bytes'] ?? 0);
            $totalBytes += $size;

            $assets[] = [
                'asset_key' => (string) $asset['asset_key'],
                'asset_kind' => (string) $asset['asset_kind'],
                'category' => (string) $asset['category'],
                'storage_path' => (string) $asset['storage_path'],
                'sha256_hash' => (string) $asset['sha256_hash'],
                'file_size_bytes' => $size,
                'platform_target' => (string) $asset['platform_target'],
                'is_required_on_boot' => (bool) $asset['is_required_on_boot'],
                'load_order' => (int) $asset['load_order'],
                'version' => (int) $asset['version'],
            ];
        }

        $pbs = $data['player_base_stats'] ?? null;
        if (! is_array($pbs)) {
            $baseModel = PlayerBaseStat::current();
            $pbs = [
                'max_health' => $baseModel->max_health,
                'base_attack_power' => $baseModel->base_attack_power,
                'attack_reach' => $baseModel->attack_reach,
                'walk_speed' => $baseModel->walk_speed,
                'sprint_speed' => $baseModel->sprint_speed,
                'jump_velocity' => $baseModel->jump_velocity,
                'dodge_speed' => $baseModel->dodge_speed,
                'dodge_duration' => $baseModel->dodge_duration,
                'dodge_cooldown' => $baseModel->dodge_cooldown,
                'gun_max_ammo' => $baseModel->gun_max_ammo,
            ];
        }

        $golems = [];
        foreach ($data['golems'] ?? [] as $g) {
            $golems[] = [
                'id' => (string) $g['id'],
                'element_code' => (int) $g['element_code'],
                'title' => (string) $g['title'],
                'element_color_hex' => (string) $g['element_color_hex'],
                'max_health' => (float) $g['max_health'],
                'attack_damage' => (float) $g['attack_damage'],
                'attack_cooldown' => (float) $g['attack_cooldown'],
                'attack_range' => (float) $g['attack_range'],
                'detection_range' => (float) $g['detection_range'],
                'patrol_range' => (float) $g['patrol_range'],
                'special_attack_damage' => (float) $g['special_attack_damage'],
                'special_attack_cooldown' => (float) $g['special_attack_cooldown'],
                'special_attack_range' => (float) $g['special_attack_range'],
                'walk_speed' => (float) $g['walk_speed'],
                'chase_speed' => (float) $g['chase_speed'],
                'rotation_speed' => (float) $g['rotation_speed'],
                'spawn_x' => (float) $g['spawn_x'],
                'spawn_y' => (float) $g['spawn_y'],
                'spawn_z' => (float) $g['spawn_z'],
                'fallback_scene_path' => (string) $g['fallback_scene_path'],
                'model_asset_key' => ! empty($g['model_asset_id']) ? ($assetKeysById[$g['model_asset_id']] ?? '') : '',
                'special_asset_key' => ! empty($g['special_asset_id']) ? ($assetKeysById[$g['special_asset_id']] ?? '') : '',
            ];
        }

        $elements = [];
        foreach ($data['elements'] ?? [] as $el) {
            $elements[] = [
                'symbol' => (string) $el['symbol'],
                'name' => (string) $el['name'],
                'description' => (string) $el['description'],
                'is_starter' => (bool) $el['is_starter'],
                'atomic_number' => (int) $el['atomic_number'],
                'relative_atomic_mass' => (float) $el['relative_atomic_mass'],
                'proton' => (int) $el['proton'],
                'electron' => (int) $el['electron'],
                'neutron' => (int) $el['neutron'],
                'electron_configuration' => (string) $el['electron_configuration'],
                'phase' => (string) $el['phase'],
                'melting_point' => (float) $el['melting_point'],
                'boiling_point' => (float) $el['boiling_point'],
                'density' => (float) $el['density'],
                'color_hex' => (string) $el['color_hex'],
                'fallback_res_path' => (string) $el['fallback_res_path'],
                'icon_asset_key' => ! empty($el['icon_asset_id']) ? ($assetKeysById[$el['icon_asset_id']] ?? '') : '',
            ];
        }

        $weaponElementsMap = [];
        foreach ($data['weapon_elements'] ?? [] as $we) {
            $weaponElementsMap[$we['weapon_id']][] = (string) $we['element_symbol'];
        }

        $weaponAudioMap = [];
        foreach ($data['weapon_audio_assets'] ?? [] as $wa) {
            $weaponAudioMap[$wa['weapon_id']][] = $wa;
        }

        $weapons = [];
        foreach ($data['weapons'] ?? [] as $w) {
            $audioAssets = [];
            foreach ($weaponAudioMap[$w['id']] ?? [] as $arow) {
                if (isset($assetKeysById[$arow['audio_asset_id']])) {
                    $audioAssets[$arow['sound_slot']] = [
                        'asset_key' => $assetKeysById[$arow['audio_asset_id']],
                        'playback_speed' => (float) $arow['playback_speed'],
                    ];
                }
            }

            $weapons[] = [
                'id' => (string) $w['id'],
                'weapon_type' => (string) $w['weapon_type'],
                'name' => (string) $w['name'],
                'formula' => (string) $w['formula'],
                'description' => (string) $w['description'],
                'chem_class' => (string) $w['chem_class'],
                'status_effect_id' => $w['status_effect_id'] !== null ? (string) $w['status_effect_id'] : null,
                'status_duration' => (float) $w['status_duration'],
                'status_dps' => (float) $w['status_dps'],
                'base_damage_mult' => (float) $w['base_damage_mult'],
                'color_hex' => (string) $w['color_hex'],
                'trail_color_hex' => (string) $w['trail_color_hex'],
                'particle_color_hex' => (string) $w['particle_color_hex'],
                'fallback_scene_path' => (string) $w['fallback_scene_path'],
                'bone_attachment' => (string) $w['bone_attachment'],
                'elements' => $weaponElementsMap[$w['id']] ?? [],
                'model_asset_key' => ! empty($w['model_asset_id']) ? ($assetKeysById[$w['model_asset_id']] ?? '') : '',
                'audio_assets' => (object) $audioAssets,
            ];
        }

        $matchups = [];
        foreach ($data['element_matchups'] ?? [] as $m) {
            $matchups[$m['chem_class']][$m['golem_element']] = (float) $m['damage_multiplier'];
        }

        $chainReactions = [];
        foreach ($data['chain_reactions'] ?? [] as $rx) {
            $chainReactions[] = [
                'primer_status_id' => (string) $rx['primer_status_id'],
                'incoming_chem_class' => (string) $rx['incoming_chem_class'],
                'reaction_name' => (string) $rx['reaction_name'],
                'bonus_damage' => (float) $rx['bonus_damage'],
                'damage_multiplier' => (float) $rx['damage_multiplier'],
                'aoe_radius' => (float) $rx['aoe_radius'],
                'causes_stagger' => (bool) $rx['causes_stagger'],
                'keep_status_id' => (string) ($rx['keep_status_id'] ?? ''),
                'color_hex' => (string) $rx['color_hex'],
            ];
        }

        $stageEnemiesMap = [];
        foreach ($data['stage_enemies'] ?? [] as $se) {
            $stageEnemiesMap[$se['stage_id']][] = (string) $se['golem_id'];
        }

        $stageRewardsMap = [];
        foreach ($data['stage_element_rewards'] ?? [] as $sr) {
            $stageRewardsMap[$sr['stage_id']][] = (string) $sr['element_symbol'];
        }

        $campaignStages = [];
        foreach ($data['campaign_stages'] ?? [] as $st) {
            $campaignStages[] = [
                'id' => (string) $st['id'],
                'stage_number' => (int) $st['stage_number'],
                'title' => (string) $st['title'],
                'location' => (string) $st['location'],
                'map_u' => (float) $st['map_u'],
                'map_v' => (float) $st['map_v'],
                'enemy_nodes' => $stageEnemiesMap[$st['id']] ?? [],
                'enemy_summary' => (string) $st['enemy_summary'],
                'hp_scale' => (float) $st['hp_scale'],
                'damage_scale' => (float) $st['damage_scale'],
                'unlock_elements' => $stageRewardsMap[$st['id']] ?? [],
                'reward_label' => (string) $st['reward_label'],
                'chemistry_hint' => (string) $st['chemistry_hint'],
            ];
        }

        $achievements = [];
        foreach ($data['achievements'] ?? [] as $ach) {
            $achievements[] = [
                'id' => (string) $ach['id'],
                'title' => (string) $ach['title'],
                'description' => (string) $ach['description'],
                'category' => (string) $ach['category'],
                'target_value' => (int) $ach['target_value'],
                'tracking_type' => (string) $ach['tracking_type'],
                'tracking_key' => (string) $ach['tracking_key'],
                'is_secret' => (bool) $ach['is_secret'],
                'color_hex' => (string) $ach['color_hex'],
            ];
        }

        $profileTitles = [];
        foreach ($data['profile_titles'] ?? [] as $t) {
            $profileTitles[] = ['label' => (string) $t['label']];
        }

        $profileEmblems = [];
        foreach ($data['profile_emblems'] ?? [] as $e) {
            $profileEmblems[] = [
                'id' => (string) $e['id'],
                'label' => (string) $e['label'],
                'element_symbol' => $e['element_symbol'],
                'fallback_res_path' => (string) $e['fallback_res_path'],
                'icon_asset_key' => ! empty($e['icon_asset_id']) ? ($assetKeysById[$e['icon_asset_id']] ?? '') : '',
                'color_hex' => (string) $e['color_hex'],
            ];
        }

        $manifestHash = hash('sha256', json_encode($assets, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '[]');

        return [
            'assets' => $assets,
            'config' => [
                'player_base_stats' => [
                    'max_health' => (float) $pbs['max_health'],
                    'base_attack_power' => (float) $pbs['base_attack_power'],
                    'attack_reach' => (float) $pbs['attack_reach'],
                    'walk_speed' => (float) $pbs['walk_speed'],
                    'sprint_speed' => (float) $pbs['sprint_speed'],
                    'jump_velocity' => (float) $pbs['jump_velocity'],
                    'dodge_speed' => (float) $pbs['dodge_speed'],
                    'dodge_duration' => (float) $pbs['dodge_duration'],
                    'dodge_cooldown' => (float) $pbs['dodge_cooldown'],
                    'gun_max_ammo' => (int) $pbs['gun_max_ammo'],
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

    /**
     * @return array{
     *     assets: list<array<string, mixed>>,
     *     config: array<string, mixed>,
     *     manifest_hash: string,
     *     total_assets_count: int,
     *     total_assets_bytes: int
     * }
     */
    private function buildSnapshotDataEloquent(): array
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

        self::invalidateCache();

        return $release;
    }

    /**
     * Return the latest published bootstrap response (or cached live snapshot if none published yet).
     *
     * @return array<string, mixed>
     */
    public function getBootstrapPayload(string $platform = 'desktop'): array
    {
        $appMeta = Cache::remember(
            self::CACHE_KEY_APP_SETTINGS,
            now()->addMinutes(5),
            function (): array {
                $settings = AppSetting::current();

                return [
                    'maintenance_mode' => (bool) $settings->maintenance_mode,
                    'maintenance_message' => (string) ($settings->maintenance_message ?? ''),
                    'min_client_version' => (string) ($settings->min_client_version ?? '1.0.0'),
                    'announcement_text' => (string) ($settings->announcement_text ?? ''),
                ];
            }
        );

        $bundle = Cache::remember(
            self::CACHE_KEY_LATEST_BOOTSTRAP,
            now()->addMinutes(5),
            function (): array {
                $latestRelease = ConfigRelease::query()->orderByDesc('version')->first();

                if ($latestRelease) {
                    $snapshot = $latestRelease->snapshot_json;

                    return [
                        'config_version' => (int) $latestRelease->version,
                        'manifest_hash' => (string) $latestRelease->manifest_hash,
                        'assets' => $snapshot['assets'] ?? [],
                        'config' => $snapshot['config'] ?? [],
                    ];
                }

                $live = $this->buildSnapshotData();

                return [
                    'config_version' => 0,
                    'manifest_hash' => $live['manifest_hash'],
                    'assets' => $live['assets'],
                    'config' => $live['config'],
                ];
            }
        );

        $assets = $this->filterAssetsByPlatform($bundle['assets'] ?? [], $platform);

        $storageBaseUrl = '';
        $supabaseUrl = (string) config('services.supabase.url');
        $bucket = (string) config('services.supabase.bucket', 'reactoria-assets');
        if ($supabaseUrl !== '') {
            $storageBaseUrl = "{$supabaseUrl}/storage/v1/object/public/{$bucket}/";
        }

        return [
            'config_version' => (int) $bundle['config_version'],
            'manifest_hash' => (string) $bundle['manifest_hash'],
            'app' => $appMeta,
            'storage_base_url' => $storageBaseUrl,
            'assets' => $assets,
            'config' => $bundle['config'] ?? [],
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
