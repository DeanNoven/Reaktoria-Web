<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BattleRun;
use App\Models\Player;
use App\Models\PlayerCampaignProgress;
use App\Models\PlayerLoadout;
use App\Models\PlayerStageProgress;
use App\Services\ConfigReleaseService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PlayerApiController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $refs = ConfigReleaseService::getStaticRefs();

        $validated = $request->validate([
            'device_id' => ['required', 'string', 'min:8', 'max:128'],
            'display_name' => ['required', 'string', 'min:2', 'max:20'],
            'emblem_id' => ['nullable', 'string', 'max:16', Rule::in($refs['profile_emblems'])],
            'title' => ['nullable', 'string', 'max:40'],
        ]);

        $deviceHash = hash_hmac('sha256', $validated['device_id'], (string) config('app.key'));

        $player = Player::query()->where('device_id', $deviceHash)->first();
        $created = false;

        if ($player) {
            if ($player->isBanned()) {
                return response()->json(['message' => 'Player account is banned.'], 403);
            }
            $player->forceFill(['last_seen_at' => now()])->save();
        } else {
            $created = true;
            $starters = $refs['starter_elements'];
            $player = DB::transaction(function () use ($deviceHash, $validated, $starters): Player {
                $now = now();
                $emblemId = $validated['emblem_id'] ?? 'flask';
                $title = $validated['title'] ?? 'Alkemis Pemula';

                $newPlayer = Player::query()->create([
                    'device_id' => $deviceHash,
                    'display_name' => trim($validated['display_name']),
                    'emblem_id' => $emblemId,
                    'title' => $title,
                    'status' => 'active',
                    'last_seen_at' => $now,
                ]);

                PlayerCampaignProgress::query()->create([
                    'player_id' => $newPlayer->id,
                    'highest_unlocked_stage' => 0,
                ]);

                if (! empty($starters)) {
                    $starterRows = [];
                    foreach ($starters as $symbol) {
                        $starterRows[] = [
                            'player_id' => $newPlayer->id,
                            'element_symbol' => $symbol,
                            'unlocked_at' => $now,
                        ];
                    }
                    DB::table('player_unlocked_elements')->insertOrIgnore($starterRows);
                }

                PlayerLoadout::query()->create([
                    'player_id' => $newPlayer->id,
                    'slot_0_weapon_id' => 'h2o_sword',
                    'slot_1_weapon_id' => null,
                    'active_slot' => 0,
                ]);

                return $newPlayer;
            });
        }

        $token = $player->createToken('godot-client')->plainTextToken;

        return response()->json([
            'access_token' => $token,
            'player' => $this->formatPlayer($player),
        ], $created ? 201 : 200);
    }

    public function show(Request $request, Player $player): JsonResponse
    {
        $this->authorizePlayer($request, $player);
        $player->forceFill(['last_seen_at' => now()])->save();

        return response()->json($this->buildFullState($player));
    }

    public function update(Request $request, Player $player): JsonResponse
    {
        $this->authorizePlayer($request, $player);
        $refs = ConfigReleaseService::getStaticRefs();

        $validated = $request->validate([
            'display_name' => ['sometimes', 'string', 'min:2', 'max:20'],
            'emblem_id' => ['sometimes', 'string', 'max:16', Rule::in($refs['profile_emblems'])],
            'title' => ['sometimes', 'string', 'max:40', Rule::in($refs['profile_titles'])],
        ]);

        if (isset($validated['display_name'])) {
            $validated['display_name'] = trim($validated['display_name']);
        }

        $player->fill($validated);
        $player->last_seen_at = now();
        $player->save();

        return response()->json([
            'player' => $this->formatPlayer($player),
        ]);
    }

    public function syncProgress(Request $request, Player $player): JsonResponse
    {
        $this->authorizePlayer($request, $player);
        $refs = ConfigReleaseService::getStaticRefs();

        $validated = $request->validate([
            'campaign' => ['sometimes', 'array'],
            'campaign.highest_unlocked_stage' => ['sometimes', 'integer', 'min:0', 'max:50'],
            'campaign.cleared_stages' => ['sometimes', 'array'],
            'campaign.stage_best_times' => ['sometimes', 'array'],
            'campaign.unlocked_elements' => ['sometimes', 'array'],
            'creative' => ['sometimes', 'array'],
            'creative.best_survival_sec' => ['sometimes', 'numeric', 'min:0'],
            'creative.best_kills' => ['sometimes', 'integer', 'min:0'],
            'creative.highest_tier' => ['sometimes', 'integer', 'min:1'],
            'loadout' => ['sometimes', 'array'],
            'loadout.slot_0_weapon_id' => ['nullable', 'string', 'max:32', Rule::in($refs['weapons'])],
            'loadout.slot_1_weapon_id' => ['nullable', 'string', 'max:32', Rule::in($refs['weapons'])],
            'loadout.active_slot' => ['sometimes', 'integer', 'in:0,1'],
            'achievements' => ['sometimes', 'array'],
            'achievements.unlocked' => ['sometimes', 'array'],
            'achievements.stats' => ['sometimes', 'array'],
            'achievements.sets' => ['sometimes', 'array'],
            'settings' => ['sometimes', 'array'],
            'settings.device_profile' => ['sometimes', 'string', Rule::in(['desktop', 'mobile'])],
            'settings.master_volume' => ['sometimes', 'numeric', 'min:0', 'max:1'],
            'settings.mouse_sensitivity' => ['sometimes', 'numeric', 'min:0.0005', 'max:0.02'],
            'settings.touch_controls_mode' => ['sometimes', 'integer', 'in:0,1,2'],
            'settings.hud_layout' => ['sometimes', 'array'],
        ]);

        DB::transaction(function () use ($player, $validated, $refs): void {
            $now = now();
            $player->forceFill(['last_seen_at' => $now])->save();

            if (isset($validated['campaign'])) {
                $camp = $validated['campaign'];
                $existingCamp = PlayerCampaignProgress::query()->find($player->id);
                $highest = max(
                    (int) ($existingCamp?->highest_unlocked_stage ?? 0),
                    (int) ($camp['highest_unlocked_stage'] ?? 0)
                );

                DB::table('player_campaign_progress')->upsert(
                    [[
                        'player_id' => $player->id,
                        'highest_unlocked_stage' => $highest,
                        'updated_at' => $now,
                    ]],
                    ['player_id'],
                    ['highest_unlocked_stage', 'updated_at']
                );

                $validStages = $refs['campaign_stages'];
                $clearedStages = $camp['cleared_stages'] ?? [];
                $bestTimes = $camp['stage_best_times'] ?? [];

                $incomingStageIds = [];
                foreach ($validStages as $stageId) {
                    $isCleared = (bool) ($clearedStages[$stageId] ?? false);
                    $incomingTime = isset($bestTimes[$stageId]) ? (float) $bestTimes[$stageId] : null;
                    if ($incomingTime !== null && $incomingTime < 2.0) {
                        $incomingTime = null;
                    }
                    if ($isCleared || $incomingTime !== null) {
                        $incomingStageIds[$stageId] = ['cleared' => $isCleared, 'time' => $incomingTime];
                    }
                }

                if (! empty($incomingStageIds)) {
                    $existingStages = PlayerStageProgress::query()
                        ->where('player_id', $player->id)
                        ->whereIn('stage_id', array_keys($incomingStageIds))
                        ->get()
                        ->keyBy('stage_id');

                    $stageUpsertRows = [];
                    foreach ($incomingStageIds as $stageId => $inc) {
                        $existingStage = $existingStages->get($stageId);
                        $bestTime = $existingStage?->best_time_sec;
                        if ($inc['time'] !== null) {
                            $bestTime = $bestTime === null ? $inc['time'] : min($bestTime, $inc['time']);
                        }

                        $stageUpsertRows[] = [
                            'player_id' => $player->id,
                            'stage_id' => $stageId,
                            'is_cleared' => ($existingStage?->is_cleared ?? false) || $inc['cleared'],
                            'best_time_sec' => $bestTime,
                            'clear_count' => $existingStage?->clear_count ?? ($inc['cleared'] ? 1 : 0),
                            'first_cleared_at' => $existingStage?->first_cleared_at ?? ($inc['cleared'] ? $now : null),
                            'updated_at' => $now,
                        ];
                    }

                    DB::table('player_stage_progress')->upsert(
                        $stageUpsertRows,
                        ['player_id', 'stage_id'],
                        ['is_cleared', 'best_time_sec', 'clear_count', 'first_cleared_at', 'updated_at']
                    );
                }

                if (! empty($camp['unlocked_elements'])) {
                    $validElements = array_flip($refs['elements']);
                    $elRows = [];
                    foreach ($camp['unlocked_elements'] as $symbol) {
                        $sym = (string) $symbol;
                        if (isset($validElements[$sym])) {
                            $elRows[$sym] = [
                                'player_id' => $player->id,
                                'element_symbol' => $sym,
                                'unlocked_at' => $now,
                            ];
                        }
                    }
                    if (! empty($elRows)) {
                        DB::table('player_unlocked_elements')->insertOrIgnore(array_values($elRows));
                    }
                }
            }

            if (isset($validated['creative'])) {
                $cr = $validated['creative'];
                $inSec = (float) ($cr['best_survival_sec'] ?? 0.0);
                $inKills = (int) ($cr['best_kills'] ?? 0);
                $inTier = (int) ($cr['highest_tier'] ?? 1);

                if ($inSec > 0.0 || $inKills > 0 || $inTier > 1) {
                    $existingCr = DB::table('player_creative_records')
                        ->where('player_id', $player->id)
                        ->first();

                    $bestSec = max((float) ($existingCr?->best_survival_sec ?? 0.0), $inSec);
                    $bestKills = max((int) ($existingCr?->best_kills ?? 0), $inKills);
                    $highestTier = max((int) ($existingCr?->highest_tier ?? 1), $inTier);

                    DB::table('player_creative_records')->upsert(
                        [[
                            'player_id' => $player->id,
                            'best_survival_sec' => $bestSec,
                            'best_kills' => $bestKills,
                            'highest_tier' => $highestTier,
                            'updated_at' => $now,
                        ]],
                        ['player_id'],
                        ['best_survival_sec', 'best_kills', 'highest_tier', 'updated_at']
                    );
                }
            }

            if (isset($validated['loadout'])) {
                $ld = $validated['loadout'];
                DB::table('player_loadouts')->upsert(
                    [[
                        'player_id' => $player->id,
                        'slot_0_weapon_id' => ! empty($ld['slot_0_weapon_id']) ? $ld['slot_0_weapon_id'] : 'h2o_sword',
                        'slot_1_weapon_id' => ! empty($ld['slot_1_weapon_id']) ? $ld['slot_1_weapon_id'] : null,
                        'active_slot' => (int) ($ld['active_slot'] ?? 0),
                        'updated_at' => $now,
                    ]],
                    ['player_id'],
                    ['slot_0_weapon_id', 'slot_1_weapon_id', 'active_slot', 'updated_at']
                );
            }

            if (isset($validated['achievements'])) {
                $ach = $validated['achievements'];
                $validAch = array_flip($refs['achievements']);

                $achRows = [];
                foreach ($ach['unlocked'] ?? [] as $achId => $ts) {
                    $aid = (string) $achId;
                    if (isset($validAch[$aid])) {
                        $unlockedAt = is_numeric($ts) && (int) $ts > 0 ? Carbon::createFromTimestamp((int) $ts) : $now;
                        $achRows[] = [
                            'player_id' => $player->id,
                            'achievement_id' => $aid,
                            'unlocked_at' => $unlockedAt,
                        ];
                    }
                }
                if (! empty($achRows)) {
                    DB::table('player_achievements')->insertOrIgnore($achRows);
                }

                $statRows = [];
                foreach ($ach['stats'] ?? [] as $statKey => $statVal) {
                    $key = substr((string) $statKey, 0, 40);
                    if ($key !== '') {
                        $statRows[] = [
                            'player_id' => $player->id,
                            'stat_key' => $key,
                            'stat_value' => max(0, (int) $statVal),
                            'updated_at' => $now,
                        ];
                    }
                }
                if (! empty($statRows)) {
                    DB::table('player_achievement_stats')->upsert(
                        $statRows,
                        ['player_id', 'stat_key'],
                        ['stat_value', 'updated_at']
                    );
                }

                $setRows = [];
                foreach ($ach['sets'] ?? [] as $setKey => $items) {
                    $sKey = substr((string) $setKey, 0, 40);
                    if ($sKey === '' || ! is_array($items)) {
                        continue;
                    }
                    foreach ($items as $itemVal) {
                        $val = substr((string) $itemVal, 0, 64);
                        if ($val !== '') {
                            $setRows[$sKey.'|'.$val] = [
                                'player_id' => $player->id,
                                'set_key' => $sKey,
                                'item_value' => $val,
                                'recorded_at' => $now,
                            ];
                        }
                    }
                }
                if (! empty($setRows)) {
                    DB::table('player_achievement_sets')->insertOrIgnore(array_values($setRows));
                }
            }

            if (isset($validated['settings'])) {
                $stg = $validated['settings'];
                $profile = $stg['device_profile'] ?? 'desktop';

                DB::table('player_settings')->upsert(
                    [[
                        'player_id' => $player->id,
                        'device_profile' => $profile,
                        'master_volume' => (float) ($stg['master_volume'] ?? 1.0),
                        'mouse_sensitivity' => (float) ($stg['mouse_sensitivity'] ?? 0.003),
                        'touch_controls_mode' => (int) ($stg['touch_controls_mode'] ?? 0),
                        'updated_at' => $now,
                    ]],
                    ['player_id', 'device_profile'],
                    ['master_volume', 'mouse_sensitivity', 'touch_controls_mode', 'updated_at']
                );

                if (isset($stg['hud_layout']) && is_array($stg['hud_layout'])) {
                    DB::table('player_hud_items')
                        ->where('player_id', $player->id)
                        ->where('device_profile', $profile)
                        ->delete();

                    $hudRows = [];
                    foreach ($stg['hud_layout'] as $itemId => $item) {
                        if (! is_array($item) || ! isset($item['x'], $item['y'])) {
                            continue;
                        }
                        $hudRows[] = [
                            'player_id' => $player->id,
                            'device_profile' => $profile,
                            'item_id' => substr((string) $itemId, 0, 32),
                            'pos_x' => max(0.0, min(1.0, (float) $item['x'])),
                            'pos_y' => max(0.0, min(1.0, (float) $item['y'])),
                            'scale' => max(0.6, min(1.6, (float) ($item['scale'] ?? 1.0))),
                        ];
                    }
                    if (! empty($hudRows)) {
                        DB::table('player_hud_items')->insert($hudRows);
                    }
                }
            }
        });

        return response()->json(['synced' => true]);
    }

    public function storeBattleRun(Request $request, Player $player): JsonResponse
    {
        $this->authorizePlayer($request, $player);
        $refs = ConfigReleaseService::getStaticRefs();

        $validated = $request->validate([
            'mode' => ['required', 'string', Rule::in(['campaign', 'creative'])],
            'stage_id' => ['nullable', 'string', 'max:16', Rule::in($refs['campaign_stages'])],
            'result' => ['required', 'string', Rule::in(['victory', 'defeat', 'abandoned'])],
            'duration_sec' => ['required', 'numeric', 'min:0'],
            'damage_taken_count' => ['sometimes', 'integer', 'min:0'],
            'enemies_defeated' => ['sometimes', 'integer', 'min:0'],
            'total_enemies' => ['sometimes', 'integer', 'min:0'],
            'slot_0_weapon_id' => ['nullable', 'string', 'max:32', Rule::in($refs['weapons'])],
            'slot_1_weapon_id' => ['nullable', 'string', 'max:32', Rule::in($refs['weapons'])],
        ]);

        $run = DB::transaction(function () use ($player, $validated): BattleRun {
            $now = now();
            $player->forceFill(['last_seen_at' => $now])->save();

            $createdRun = BattleRun::query()->create([
                'player_id' => $player->id,
                'mode' => $validated['mode'],
                'stage_id' => $validated['stage_id'] ?? null,
                'result' => $validated['result'],
                'duration_sec' => (float) $validated['duration_sec'],
                'damage_taken_count' => (int) ($validated['damage_taken_count'] ?? 0),
                'enemies_defeated' => (int) ($validated['enemies_defeated'] ?? 0),
                'total_enemies' => (int) ($validated['total_enemies'] ?? 0),
                'slot_0_weapon_id' => $validated['slot_0_weapon_id'] ?? null,
                'slot_1_weapon_id' => $validated['slot_1_weapon_id'] ?? null,
                'played_at' => $now,
            ]);

            if (
                $validated['mode'] === 'campaign'
                && $validated['result'] === 'victory'
                && ! empty($validated['stage_id'])
                && (float) $validated['duration_sec'] >= 2.0
            ) {
                $existing = PlayerStageProgress::query()
                    ->where('player_id', $player->id)
                    ->where('stage_id', $validated['stage_id'])
                    ->first();

                $newDuration = (float) $validated['duration_sec'];
                $best = $existing?->best_time_sec === null
                    ? $newDuration
                    : min($existing->best_time_sec, $newDuration);

                DB::table('player_stage_progress')->upsert(
                    [[
                        'player_id' => $player->id,
                        'stage_id' => $validated['stage_id'],
                        'is_cleared' => true,
                        'best_time_sec' => $best,
                        'clear_count' => ($existing?->clear_count ?? 0) + 1,
                        'first_cleared_at' => $existing?->first_cleared_at ?? $now,
                        'updated_at' => $now,
                    ]],
                    ['player_id', 'stage_id'],
                    ['is_cleared', 'best_time_sec', 'clear_count', 'first_cleared_at', 'updated_at']
                );
            } elseif ($validated['mode'] === 'creative' && (float) $validated['duration_sec'] > 0.0) {
                $existingCr = DB::table('player_creative_records')
                    ->where('player_id', $player->id)
                    ->first();

                DB::table('player_creative_records')->upsert(
                    [[
                        'player_id' => $player->id,
                        'best_survival_sec' => max((float) ($existingCr?->best_survival_sec ?? 0.0), (float) $validated['duration_sec']),
                        'best_kills' => max((int) ($existingCr?->best_kills ?? 0), (int) ($validated['enemies_defeated'] ?? 0)),
                        'highest_tier' => (int) ($existingCr?->highest_tier ?? 1),
                        'updated_at' => $now,
                    ]],
                    ['player_id'],
                    ['best_survival_sec', 'best_kills', 'highest_tier', 'updated_at']
                );
            }

            return $createdRun;
        });

        return response()->json(['id' => $run->id], 201);
    }

    public function resetProgress(Request $request, Player $player): JsonResponse
    {
        $this->authorizePlayer($request, $player);
        $starters = ConfigReleaseService::getStaticRefs()['starter_elements'];

        DB::transaction(function () use ($player, $starters): void {
            $now = now();
            DB::table('player_campaign_progress')->upsert(
                [[
                    'player_id' => $player->id,
                    'highest_unlocked_stage' => 0,
                    'updated_at' => $now,
                ]],
                ['player_id'],
                ['highest_unlocked_stage', 'updated_at']
            );

            DB::table('player_stage_progress')->where('player_id', $player->id)->delete();
            DB::table('player_unlocked_elements')->where('player_id', $player->id)->delete();

            if (! empty($starters)) {
                $rows = [];
                foreach ($starters as $symbol) {
                    $rows[] = [
                        'player_id' => $player->id,
                        'element_symbol' => $symbol,
                        'unlocked_at' => $now,
                    ];
                }
                DB::table('player_unlocked_elements')->insertOrIgnore($rows);
            }
        });

        return response()->json(['reset' => true]);
    }

    public function destroy(Request $request, Player $player): JsonResponse
    {
        $this->authorizePlayer($request, $player, blockBanned: false);

        DB::transaction(function () use ($player): void {
            $player->tokens()->delete();
            $player->delete();
        });

        return response()->json(['deleted' => true]);
    }

    private function authorizePlayer(Request $request, Player $player, bool $blockBanned = true): void
    {
        $authUser = $request->user();
        if (! $authUser instanceof Player || $authUser->id !== $player->id) {
            abort(403, 'Forbidden.');
        }

        if ($blockBanned && $player->isBanned()) {
            abort(403, 'Player account is banned.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function formatPlayer(Player $player): array
    {
        return [
            'id' => $player->id,
            'display_name' => $player->display_name,
            'emblem_id' => $player->emblem_id,
            'title' => $player->title,
            'status' => $player->status,
            'created_at' => $player->created_at?->timestamp ?? time(),
            'updated_at' => $player->updated_at?->timestamp ?? time(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildFullState(Player $player): array
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            return $this->buildFullStatePgsql($player);
        }

        return $this->buildFullStateEloquent($player);
    }

    /**
     * Single-roundtrip Postgres query for GET /api/v1/players/{id}.
     *
     * @return array<string, mixed>
     */
    private function buildFullStatePgsql(Player $player): array
    {
        $pid = $player->id;
        $row = DB::selectOne("
            SELECT json_build_object(
                'campaign', (SELECT row_to_json(t) FROM (SELECT highest_unlocked_stage FROM player_campaign_progress WHERE player_id = ? LIMIT 1) t),
                'stages', COALESCE((SELECT json_agg(t) FROM (SELECT stage_id, is_cleared, best_time_sec FROM player_stage_progress WHERE player_id = ?) t), '[]'::json),
                'unlocked_elements', COALESCE((SELECT json_agg(element_symbol) FROM player_unlocked_elements WHERE player_id = ?), '[]'::json),
                'loadout', (SELECT row_to_json(t) FROM (SELECT slot_0_weapon_id, slot_1_weapon_id, active_slot FROM player_loadouts WHERE player_id = ? LIMIT 1) t),
                'achievements', COALESCE((SELECT json_agg(t) FROM (SELECT achievement_id, EXTRACT(EPOCH FROM unlocked_at)::bigint AS unlocked_ts FROM player_achievements WHERE player_id = ?) t), '[]'::json),
                'ach_stats', COALESCE((SELECT json_agg(t) FROM (SELECT stat_key, stat_value FROM player_achievement_stats WHERE player_id = ?) t), '[]'::json),
                'ach_sets', COALESCE((SELECT json_agg(t) FROM (SELECT set_key, item_value FROM player_achievement_sets WHERE player_id = ?) t), '[]'::json),
                'settings', (SELECT row_to_json(t) FROM (SELECT device_profile, master_volume, mouse_sensitivity, touch_controls_mode FROM player_settings WHERE player_id = ? ORDER BY device_profile LIMIT 1) t),
                'hud_items', COALESCE((SELECT json_agg(t) FROM (SELECT device_profile, item_id, pos_x, pos_y, scale FROM player_hud_items WHERE player_id = ?) t), '[]'::json),
                'creative', (SELECT row_to_json(t) FROM (SELECT best_survival_sec, best_kills, highest_tier FROM player_creative_records WHERE player_id = ? LIMIT 1) t)
            ) AS payload
        ", [$pid, $pid, $pid, $pid, $pid, $pid, $pid, $pid, $pid, $pid]);

        $data = json_decode((string) ($row->payload ?? '{}'), true) ?: [];

        $clearedStages = [];
        $stageBestTimes = [];
        foreach ($data['stages'] ?? [] as $srow) {
            $clearedStages[$srow['stage_id']] = (bool) $srow['is_cleared'];
            if ($srow['best_time_sec'] !== null) {
                $stageBestTimes[$srow['stage_id']] = (float) $srow['best_time_sec'];
            }
        }

        $unlockedAch = [];
        foreach ($data['achievements'] ?? [] as $arow) {
            $unlockedAch[$arow['achievement_id']] = (int) $arow['unlocked_ts'];
        }

        $achStats = [];
        foreach ($data['ach_stats'] ?? [] as $strow) {
            $achStats[$strow['stat_key']] = (int) $strow['stat_value'];
        }

        $achSets = [];
        foreach ($data['ach_sets'] ?? [] as $setrow) {
            $achSets[$setrow['set_key']][] = (string) $setrow['item_value'];
        }

        $settingsRow = $data['settings'] ?? null;
        $deviceProfile = (string) ($settingsRow['device_profile'] ?? 'desktop');
        $hudLayout = [];
        foreach ($data['hud_items'] ?? [] as $hud) {
            if (($hud['device_profile'] ?? 'desktop') === $deviceProfile) {
                $hudLayout[$hud['item_id']] = [
                    'x' => (float) $hud['pos_x'],
                    'y' => (float) $hud['pos_y'],
                    'scale' => (float) $hud['scale'],
                ];
            }
        }

        $camp = $data['campaign'] ?? null;
        $loadout = $data['loadout'] ?? null;
        $creativeRow = $data['creative'] ?? null;

        return [
            'player' => $this->formatPlayer($player),
            'campaign' => [
                'highest_unlocked_stage' => (int) ($camp['highest_unlocked_stage'] ?? 0),
                'cleared_stages' => (object) $clearedStages,
                'stage_best_times' => (object) $stageBestTimes,
                'unlocked_elements' => array_values($data['unlocked_elements'] ?? []),
            ],
            'creative' => [
                'best_survival_sec' => (float) ($creativeRow['best_survival_sec'] ?? 0.0),
                'best_kills' => (int) ($creativeRow['best_kills'] ?? 0),
                'highest_tier' => (int) ($creativeRow['highest_tier'] ?? 1),
            ],
            'loadout' => [
                'slot_0_weapon_id' => (string) ($loadout['slot_0_weapon_id'] ?? 'h2o_sword'),
                'slot_1_weapon_id' => (string) ($loadout['slot_1_weapon_id'] ?? ''),
                'active_slot' => (int) ($loadout['active_slot'] ?? 0),
            ],
            'achievements' => [
                'unlocked' => (object) $unlockedAch,
                'stats' => (object) $achStats,
                'sets' => (object) $achSets,
            ],
            'settings' => [
                'device_profile' => $deviceProfile,
                'master_volume' => (float) ($settingsRow['master_volume'] ?? 1.0),
                'mouse_sensitivity' => (float) ($settingsRow['mouse_sensitivity'] ?? 0.003),
                'touch_controls_mode' => (int) ($settingsRow['touch_controls_mode'] ?? 0),
                'hud_layout' => (object) $hudLayout,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildFullStateEloquent(Player $player): array
    {
        $camp = PlayerCampaignProgress::query()->find($player->id);
        $stages = PlayerStageProgress::query()->where('player_id', $player->id)->get();

        $clearedStages = [];
        $stageBestTimes = [];
        foreach ($stages as $row) {
            $clearedStages[$row->stage_id] = (bool) $row->is_cleared;
            if ($row->best_time_sec !== null) {
                $stageBestTimes[$row->stage_id] = (float) $row->best_time_sec;
            }
        }

        $unlockedElements = DB::table('player_unlocked_elements')
            ->where('player_id', $player->id)
            ->pluck('element_symbol')
            ->values()
            ->all();

        $loadout = PlayerLoadout::query()->find($player->id);

        $unlockedAch = [];
        foreach (DB::table('player_achievements')->where('player_id', $player->id)->get() as $row) {
            $unlockedAch[$row->achievement_id] = Carbon::parse($row->unlocked_at)->timestamp;
        }

        $achStats = [];
        foreach (DB::table('player_achievement_stats')->where('player_id', $player->id)->get() as $row) {
            $achStats[$row->stat_key] = (int) $row->stat_value;
        }

        $achSets = [];
        foreach (DB::table('player_achievement_sets')->where('player_id', $player->id)->get() as $row) {
            $achSets[$row->set_key][] = $row->item_value;
        }

        $settingsRow = DB::table('player_settings')
            ->where('player_id', $player->id)
            ->orderBy('device_profile')
            ->first();

        $deviceProfile = $settingsRow?->device_profile ?? 'desktop';
        $hudLayout = [];
        foreach (DB::table('player_hud_items')
            ->where('player_id', $player->id)
            ->where('device_profile', $deviceProfile)
            ->get() as $hud) {
            $hudLayout[$hud->item_id] = [
                'x' => (float) $hud->pos_x,
                'y' => (float) $hud->pos_y,
                'scale' => (float) $hud->scale,
            ];
        }

        $creativeRow = DB::table('player_creative_records')
            ->where('player_id', $player->id)
            ->first();

        return [
            'player' => $this->formatPlayer($player),
            'campaign' => [
                'highest_unlocked_stage' => (int) ($camp?->highest_unlocked_stage ?? 0),
                'cleared_stages' => (object) $clearedStages,
                'stage_best_times' => (object) $stageBestTimes,
                'unlocked_elements' => $unlockedElements,
            ],
            'creative' => [
                'best_survival_sec' => (float) ($creativeRow?->best_survival_sec ?? 0.0),
                'best_kills' => (int) ($creativeRow?->best_kills ?? 0),
                'highest_tier' => (int) ($creativeRow?->highest_tier ?? 1),
            ],
            'loadout' => [
                'slot_0_weapon_id' => $loadout?->slot_0_weapon_id ?? 'h2o_sword',
                'slot_1_weapon_id' => $loadout?->slot_1_weapon_id ?? '',
                'active_slot' => (int) ($loadout?->active_slot ?? 0),
            ],
            'achievements' => [
                'unlocked' => (object) $unlockedAch,
                'stats' => (object) $achStats,
                'sets' => (object) $achSets,
            ],
            'settings' => [
                'device_profile' => $deviceProfile,
                'master_volume' => (float) ($settingsRow?->master_volume ?? 1.0),
                'mouse_sensitivity' => (float) ($settingsRow?->mouse_sensitivity ?? 0.003),
                'touch_controls_mode' => (int) ($settingsRow?->touch_controls_mode ?? 0),
                'hud_layout' => (object) $hudLayout,
            ],
        ];
    }
}
