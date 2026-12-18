<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\Golem;
use App\Models\Player;
use App\Models\PlayerBaseStat;
use App\Models\Weapon;
use Database\Seeders\ReactoriaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReactoriaAdminAndApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ReactoriaSeeder::class);
    }

    public function test_navbar_displays_admin_panel_button_next_to_enter_game(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Enter Game');
        $response->assertSee('Admin Panel');
    }

    public function test_admin_panel_requires_access_code_and_supports_changing_it(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');

        $this->postJson('/admin/unlock', ['access_code' => '9999'])
            ->assertStatus(422);

        $this->postJson('/admin/unlock', ['access_code' => '0903'])
            ->assertOk()
            ->assertJsonStructure(['redirect']);

        $this->get('/admin')->assertOk()->assertSee('Profil & Progres Player', false);

        $this->patch('/admin/access-code', [
            'current_code' => '0903',
            'new_code' => '4567',
            'new_code_confirmation' => '4567',
        ])->assertRedirect('/admin?tab=publish');

        $this->post('/admin/logout')->assertRedirect('/');
        $this->get('/admin')->assertRedirect('/admin/login');

        $this->postJson('/admin/unlock', ['access_code' => '0903'])
            ->assertStatus(422);

        $this->postJson('/admin/unlock', ['access_code' => '4567'])
            ->assertOk();
    }

    public function test_admin_can_update_golem_weapon_stats_and_publish_to_bootstrap(): void
    {
        $this->post('/admin/unlock', ['access_code' => '0903'])->assertRedirect();

        $golem = Golem::query()->findOrFail('GolemEarth');
        $this->patch("/admin/golems/{$golem->id}", [
            'title' => $golem->title,
            'max_health' => 450,
            'attack_damage' => 52,
            'special_attack_damage' => 60,
            'detection_range' => 16.5,
            'attack_range' => $golem->attack_range,
            'patrol_range' => $golem->patrol_range,
            'attack_cooldown' => $golem->attack_cooldown,
            'special_attack_cooldown' => $golem->special_attack_cooldown,
            'special_attack_range' => $golem->special_attack_range,
            'walk_speed' => $golem->walk_speed,
            'chase_speed' => $golem->chase_speed,
            'rotation_speed' => $golem->rotation_speed,
            'spawn_x' => $golem->spawn_x,
            'spawn_y' => $golem->spawn_y,
            'spawn_z' => $golem->spawn_z,
        ])->assertRedirect('/admin?tab=golems');

        $weapon = Weapon::query()->findOrFail('h2o_sword');
        $this->patch("/admin/weapons/{$weapon->id}", [
            'name' => $weapon->name,
            'base_damage_mult' => 1.45,
            'status_dps' => 4.0,
            'status_duration' => 7.0,
            'status_effect_id' => 'wet',
        ])->assertRedirect('/admin?tab=weapons');

        $baseStats = PlayerBaseStat::current();
        $this->patch('/admin/player-stats', [
            'max_health' => $baseStats->max_health,
            'base_attack_power' => 60,
            'attack_reach' => $baseStats->attack_reach,
            'walk_speed' => $baseStats->walk_speed,
            'sprint_speed' => $baseStats->sprint_speed,
            'jump_velocity' => $baseStats->jump_velocity,
            'dodge_speed' => $baseStats->dodge_speed,
            'dodge_duration' => $baseStats->dodge_duration,
            'dodge_cooldown' => $baseStats->dodge_cooldown,
            'gun_max_ammo' => $baseStats->gun_max_ammo,
        ])->assertRedirect('/admin?tab=weapons');

        $this->post('/admin/publish', ['changelog' => 'Buff GolemEarth & Aqua Saber'])
            ->assertRedirect('/admin?tab=publish');

        $bootstrap = $this->getJson('/api/v1/bootstrap?platform=desktop');
        $bootstrap->assertOk()
            ->assertJsonPath('config_version', 1)
            ->assertJsonPath('config.player_base_stats.base_attack_power', 60);

        $golems = collect($bootstrap->json('config.golems'));
        $earth = $golems->firstWhere('id', 'GolemEarth');
        $this->assertSame(52, $earth['attack_damage']);
        $this->assertSame(16.5, $earth['detection_range']);

        $weapons = collect($bootstrap->json('config.weapons'));
        $sword = $weapons->firstWhere('id', 'h2o_sword');
        $this->assertSame(1.45, $sword['base_damage_mult']);

        // Option B: subsequent draft edit stays frozen on v1 until admin clicks Publish Config again
        $this->patch("/admin/golems/{$golem->id}", [
            'title' => 'Draft Golem Title',
            'max_health' => 777,
            'attack_damage' => 52,
            'special_attack_damage' => 60,
            'detection_range' => 16.5,
            'attack_range' => $golem->attack_range,
            'patrol_range' => $golem->patrol_range,
            'attack_cooldown' => $golem->attack_cooldown,
            'special_attack_cooldown' => $golem->special_attack_cooldown,
            'special_attack_range' => $golem->special_attack_range,
            'walk_speed' => $golem->walk_speed,
            'chase_speed' => $golem->chase_speed,
            'rotation_speed' => $golem->rotation_speed,
            'spawn_x' => $golem->spawn_x,
            'spawn_y' => $golem->spawn_y,
            'spawn_z' => $golem->spawn_z,
        ])->assertRedirect('/admin?tab=golems');

        $stillV1 = $this->getJson('/api/v1/bootstrap?platform=desktop')->assertOk();
        $stillV1->assertJsonPath('config_version', 1);
        $earthV1 = collect($stillV1->json('config.golems'))->firstWhere('id', 'GolemEarth');
        $this->assertSame(450, $earthV1['max_health']);

        $this->post('/admin/publish', ['changelog' => 'Publish v2 draft'])
            ->assertRedirect('/admin?tab=publish');

        $nowV2 = $this->getJson('/api/v1/bootstrap?platform=desktop')->assertOk();
        $nowV2->assertJsonPath('config_version', 2);
        $earthV2 = collect($nowV2->json('config.golems'))->firstWhere('id', 'GolemEarth');
        $this->assertSame(777, $earthV2['max_health']);
        $this->assertSame('Draft Golem Title', $earthV2['title']);
    }

    public function test_godot_player_crud_progress_leaderboard_and_admin_ban_flow(): void
    {
        $createRes = $this->postJson('/api/v1/players', [
            'device_id' => 'device-uuid-1234567890',
            'display_name' => 'Aria',
            'emblem_id' => 'H',
            'title' => 'Alkemis Pemula',
        ]);

        $createRes->assertCreated()
            ->assertJsonPath('player.display_name', 'Aria');

        $token = $createRes->json('access_token');
        $playerId = $createRes->json('player.id');

        $otherRes = $this->postJson('/api/v1/players', [
            'device_id' => 'other-device-1234567890',
            'display_name' => 'Kael',
            'emblem_id' => 'O',
            'title' => 'Penempa Unsur',
        ]);
        $otherId = $otherRes->json('player.id');

        $this->withToken($token)
            ->getJson("/api/v1/players/{$otherId}")
            ->assertForbidden();

        $this->withToken($token)
            ->putJson("/api/v1/players/{$playerId}/progress", [
                'campaign' => [
                    'highest_unlocked_stage' => 1,
                    'cleared_stages' => ['stage_1' => true],
                    'stage_best_times' => ['stage_1' => 42.5],
                    'unlocked_elements' => ['H', 'O', 'Mg', 'C', 'Na'],
                ],
                'creative' => [
                    'best_survival_sec' => 245.5,
                    'best_kills' => 11,
                    'highest_tier' => 3,
                ],
                'loadout' => [
                    'slot_0_weapon_id' => 'h2o_sword',
                    'slot_1_weapon_id' => 'naoh_spear',
                    'active_slot' => 0,
                ],
                'achievements' => [
                    'unlocked' => ['first_spark' => 1766061000],
                    'stats' => ['reactions' => 4],
                    'sets' => ['crafted_weapons' => ['h2o_sword', 'naoh_spear']],
                ],
            ])
            ->assertOk()
            ->assertJson(['synced' => true]);

        $this->withToken($token)
            ->postJson("/api/v1/players/{$playerId}/battle-runs", [
                'mode' => 'campaign',
                'stage_id' => 'stage_1',
                'result' => 'victory',
                'duration_sec' => 31.4,
                'damage_taken_count' => 0,
                'enemies_defeated' => 1,
                'total_enemies' => 1,
                'slot_0_weapon_id' => 'h2o_sword',
            ])
            ->assertCreated();

        $this->withToken($token)
            ->getJson('/api/v1/leaderboards/stage_1')
            ->assertOk()
            ->assertJsonPath('entries.0.display_name', 'Aria')
            ->assertJsonPath('entries.0.best_time_sec', 31.4)
            ->assertJsonPath('my_entry.rank', 1);

        $this->withToken($token)
            ->getJson('/api/v1/leaderboards/creative')
            ->assertOk()
            ->assertJsonPath('entries.0.display_name', 'Aria')
            ->assertJsonPath('entries.0.best_survival_sec', 245.5)
            ->assertJsonPath('entries.0.best_kills', 11)
            ->assertJsonPath('entries.0.highest_tier', 3)
            ->assertJsonPath('my_entry.rank', 1);

        $this->post('/admin/unlock', ['access_code' => '0903']);
        $this->get("/admin?tab=players&player={$playerId}")
            ->assertOk()
            ->assertSee('Aria')
            ->assertSee('naoh_spear');

        $this->patch("/admin/players/{$playerId}/status", [
            'status' => 'banned',
            'ban_reason' => 'Test ban',
        ])->assertRedirect();

        $player = Player::query()->findOrFail($playerId);
        $this->assertTrue($player->isBanned());
        $this->assertCount(0, $player->tokens);

        $this->getJson('/api/v1/leaderboards/stage_1')
            ->assertOk()
            ->assertJsonCount(0, 'entries');

        $this->assertInstanceOf(AppSetting::class, AppSetting::current());
    }
}
