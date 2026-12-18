<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('admin_users')) {
            Schema::create('admin_users', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 80);
                $table->string('email', 120)->unique();
                $table->string('password', 255);
                $table->string('role', 24)->default('game_designer');
                $table->boolean('is_active')->default(true);
                $table->rememberToken();
                $table->timestampTz('last_login_at')->nullable();
                $table->timestampsTz();
            });
        }

        if (! Schema::hasTable('game_assets')) {
            Schema::create('game_assets', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->string('asset_key', 120)->unique();
                $table->string('asset_kind', 24);
                $table->string('category', 32);
                $table->string('storage_bucket', 64)->default('reactoria-assets');
                $table->string('storage_path', 255)->unique();
                $table->string('mime_type', 80);
                $table->bigInteger('file_size_bytes');
                $table->char('sha256_hash', 64);
                $table->string('platform_target', 16)->default('all');
                $table->boolean('is_required_on_boot')->default(true);
                $table->integer('load_order')->default(0);
                $table->integer('version')->default(1);
                $table->boolean('is_active')->default(true);
                $table->foreignId('uploaded_by')->nullable()->constrained('admin_users')->nullOnDelete();
                $table->timestampsTz();
            });
        }

        if (! Schema::hasTable('elements')) {
            Schema::create('elements', function (Blueprint $table): void {
                $table->string('symbol', 4)->primary();
                $table->string('name', 64);
                $table->text('description');
                $table->boolean('is_starter')->default(false);
                $table->smallInteger('atomic_number');
                $table->decimal('relative_atomic_mass', 8, 4);
                $table->smallInteger('proton');
                $table->smallInteger('electron');
                $table->smallInteger('neutron');
                $table->string('electron_configuration', 64);
                $table->string('phase', 16);
                $table->decimal('melting_point', 8, 2);
                $table->decimal('boiling_point', 8, 2);
                $table->decimal('density', 10, 6);
                $table->string('color_hex', 9);
                $table->foreignUuid('icon_asset_id')->nullable()->constrained('game_assets')->nullOnDelete();
                $table->string('fallback_res_path', 160);
                $table->smallInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestampTz('updated_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('status_effects')) {
            Schema::create('status_effects', function (Blueprint $table): void {
                $table->string('id', 24)->primary();
                $table->string('label', 32);
                $table->string('color_hex', 9);
                $table->text('description')->nullable();
            });
        }

        if (! Schema::hasTable('weapons')) {
            Schema::create('weapons', function (Blueprint $table): void {
                $table->string('id', 32)->primary();
                $table->string('weapon_type', 16);
                $table->string('name', 64);
                $table->string('formula', 32);
                $table->text('description');
                $table->string('chem_class', 24);
                $table->string('status_effect_id', 24)->nullable();
                $table->foreign('status_effect_id')->references('id')->on('status_effects');
                $table->float('status_duration')->default(0.0);
                $table->float('status_dps')->default(0.0);
                $table->float('base_damage_mult')->default(1.0);
                $table->string('color_hex', 9);
                $table->string('trail_color_hex', 9);
                $table->string('particle_color_hex', 9);
                $table->foreignUuid('model_asset_id')->nullable()->constrained('game_assets')->nullOnDelete();
                $table->foreignUuid('projectile_asset_id')->nullable()->constrained('game_assets')->nullOnDelete();
                $table->string('fallback_scene_path', 160);
                $table->string('bone_attachment', 32)->nullable();
                $table->smallInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestampTz('updated_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('weapon_elements')) {
            Schema::create('weapon_elements', function (Blueprint $table): void {
                $table->string('weapon_id', 32);
                $table->string('element_symbol', 4);
                $table->primary(['weapon_id', 'element_symbol']);
                $table->foreign('weapon_id')->references('id')->on('weapons')->cascadeOnDelete();
                $table->foreign('element_symbol')->references('symbol')->on('elements')->restrictOnDelete();
            });
        }

        if (! Schema::hasTable('weapon_audio_assets')) {
            Schema::create('weapon_audio_assets', function (Blueprint $table): void {
                $table->string('weapon_id', 32);
                $table->string('sound_slot', 24);
                $table->foreignUuid('audio_asset_id')->constrained('game_assets')->restrictOnDelete();
                $table->float('playback_speed')->default(1.0);
                $table->primary(['weapon_id', 'sound_slot']);
                $table->foreign('weapon_id')->references('id')->on('weapons')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('element_matchups')) {
            Schema::create('element_matchups', function (Blueprint $table): void {
                $table->string('chem_class', 24);
                $table->string('golem_element', 16);
                $table->float('damage_multiplier')->default(1.0);
                $table->timestampTz('updated_at')->useCurrent();
                $table->primary(['chem_class', 'golem_element']);
            });
        }

        if (! Schema::hasTable('chain_reactions')) {
            Schema::create('chain_reactions', function (Blueprint $table): void {
                $table->id();
                $table->string('primer_status_id', 24);
                $table->string('incoming_chem_class', 24);
                $table->string('reaction_name', 40);
                $table->float('bonus_damage')->default(0.0);
                $table->float('damage_multiplier')->default(1.0);
                $table->float('aoe_radius')->default(0.0);
                $table->boolean('causes_stagger')->default(false);
                $table->string('keep_status_id', 24)->nullable();
                $table->string('color_hex', 9);
                $table->boolean('is_active')->default(true);
                $table->timestampTz('updated_at')->useCurrent();
                $table->unique(['primer_status_id', 'incoming_chem_class']);
            });
        }

        if (! Schema::hasTable('golems')) {
            Schema::create('golems', function (Blueprint $table): void {
                $table->string('id', 32)->primary();
                $table->smallInteger('element_code')->unique();
                $table->string('element_name', 16)->unique();
                $table->string('title', 64);
                $table->string('element_color_hex', 9);
                $table->float('max_health');
                $table->float('attack_damage');
                $table->float('attack_cooldown')->default(0.5);
                $table->float('attack_range')->default(1.5);
                $table->float('detection_range')->default(10.0);
                $table->float('patrol_range')->default(5.0);
                $table->float('special_attack_damage');
                $table->float('special_attack_cooldown')->default(7.0);
                $table->float('special_attack_range')->default(4.5);
                $table->float('walk_speed')->default(2.4);
                $table->float('chase_speed')->default(3.0);
                $table->float('rotation_speed')->default(4.5);
                $table->float('spawn_x')->default(0.0);
                $table->float('spawn_y')->default(0.4);
                $table->float('spawn_z')->default(0.0);
                $table->foreignUuid('model_asset_id')->nullable()->constrained('game_assets')->nullOnDelete();
                $table->foreignUuid('special_asset_id')->nullable()->constrained('game_assets')->nullOnDelete();
                $table->string('fallback_scene_path', 160);
                $table->boolean('is_active')->default(true);
                $table->timestampTz('updated_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('campaign_stages')) {
            Schema::create('campaign_stages', function (Blueprint $table): void {
                $table->string('id', 16)->primary();
                $table->smallInteger('stage_number')->unique();
                $table->string('title', 64);
                $table->string('location', 80);
                $table->float('map_u');
                $table->float('map_v');
                $table->string('enemy_summary', 120);
                $table->float('hp_scale')->default(1.0);
                $table->float('damage_scale')->default(1.0);
                $table->string('reward_label', 120);
                $table->text('chemistry_hint');
                $table->boolean('is_active')->default(true);
                $table->timestampTz('updated_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('stage_enemies')) {
            Schema::create('stage_enemies', function (Blueprint $table): void {
                $table->string('stage_id', 16);
                $table->string('golem_id', 32);
                $table->smallInteger('spawn_order')->default(1);
                $table->primary(['stage_id', 'golem_id']);
                $table->foreign('stage_id')->references('id')->on('campaign_stages')->cascadeOnDelete();
                $table->foreign('golem_id')->references('id')->on('golems')->restrictOnDelete();
            });
        }

        if (! Schema::hasTable('stage_element_rewards')) {
            Schema::create('stage_element_rewards', function (Blueprint $table): void {
                $table->string('stage_id', 16);
                $table->string('element_symbol', 4);
                $table->primary(['stage_id', 'element_symbol']);
                $table->foreign('stage_id')->references('id')->on('campaign_stages')->cascadeOnDelete();
                $table->foreign('element_symbol')->references('symbol')->on('elements')->restrictOnDelete();
            });
        }

        if (! Schema::hasTable('achievements')) {
            Schema::create('achievements', function (Blueprint $table): void {
                $table->string('id', 40)->primary();
                $table->string('title', 64);
                $table->text('description');
                $table->string('category', 24);
                $table->integer('target_value')->default(1);
                $table->string('tracking_type', 16);
                $table->string('tracking_key', 40)->nullable();
                $table->boolean('is_secret')->default(false);
                $table->string('color_hex', 9);
                $table->smallInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestampTz('updated_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('profile_titles')) {
            Schema::create('profile_titles', function (Blueprint $table): void {
                $table->id();
                $table->string('label', 40)->unique();
                $table->smallInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
            });
        }

        if (! Schema::hasTable('profile_emblems')) {
            Schema::create('profile_emblems', function (Blueprint $table): void {
                $table->string('id', 16)->primary();
                $table->string('label', 40);
                $table->string('element_symbol', 4)->nullable();
                $table->foreignUuid('icon_asset_id')->nullable()->constrained('game_assets')->nullOnDelete();
                $table->string('fallback_res_path', 160);
                $table->string('color_hex', 9);
                $table->smallInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
            });
        }

        if (! Schema::hasTable('player_base_stats')) {
            Schema::create('player_base_stats', function (Blueprint $table): void {
                $table->smallInteger('id')->primary();
                $table->float('max_health')->default(100.0);
                $table->float('base_attack_power')->default(45.0);
                $table->float('attack_reach')->default(2.0);
                $table->float('walk_speed')->default(5.0);
                $table->float('sprint_speed')->default(8.5);
                $table->float('jump_velocity')->default(7.0);
                $table->float('dodge_speed')->default(10.0);
                $table->float('dodge_duration')->default(0.65);
                $table->float('dodge_cooldown')->default(0.5);
                $table->smallInteger('gun_max_ammo')->default(10);
                $table->timestampTz('updated_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('app_settings')) {
            Schema::create('app_settings', function (Blueprint $table): void {
                $table->smallInteger('id')->primary();
                $table->boolean('maintenance_mode')->default(false);
                $table->text('maintenance_message')->nullable();
                $table->string('min_client_version', 24)->default('1.0.0');
                $table->text('announcement_text')->nullable();
                $table->string('admin_access_code_hash', 255)->nullable();
                $table->timestampTz('updated_at')->useCurrent();
            });
        } elseif (! Schema::hasColumn('app_settings', 'admin_access_code_hash')) {
            Schema::table('app_settings', function (Blueprint $table): void {
                $table->string('admin_access_code_hash', 255)->nullable();
            });
        }

        if (! Schema::hasTable('players')) {
            Schema::create('players', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->string('device_id', 128)->nullable()->unique();
                $table->string('display_name', 20);
                $table->string('emblem_id', 16)->default('flask');
                $table->string('title', 40)->default('Alkemis Pemula');
                $table->string('status', 16)->default('active');
                $table->text('ban_reason')->nullable();
                $table->timestampsTz();
                $table->timestampTz('last_seen_at')->useCurrent();
                $table->foreign('emblem_id')->references('id')->on('profile_emblems');
            });
        }

        if (! Schema::hasTable('player_campaign_progress')) {
            Schema::create('player_campaign_progress', function (Blueprint $table): void {
                $table->uuid('player_id')->primary();
                $table->smallInteger('highest_unlocked_stage')->default(0);
                $table->timestampTz('updated_at')->useCurrent();
                $table->foreign('player_id')->references('id')->on('players')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('player_stage_progress')) {
            Schema::create('player_stage_progress', function (Blueprint $table): void {
                $table->uuid('player_id');
                $table->string('stage_id', 16);
                $table->boolean('is_cleared')->default(false);
                $table->float('best_time_sec')->nullable();
                $table->integer('clear_count')->default(0);
                $table->timestampTz('first_cleared_at')->nullable();
                $table->timestampTz('updated_at')->useCurrent();
                $table->primary(['player_id', 'stage_id']);
                $table->foreign('player_id')->references('id')->on('players')->cascadeOnDelete();
                $table->foreign('stage_id')->references('id')->on('campaign_stages')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('player_creative_records')) {
            Schema::create('player_creative_records', function (Blueprint $table): void {
                $table->uuid('player_id')->primary();
                $table->float('best_survival_sec')->default(0.0);
                $table->integer('best_kills')->default(0);
                $table->smallInteger('highest_tier')->default(1);
                $table->timestampTz('updated_at')->useCurrent();
                $table->foreign('player_id')->references('id')->on('players')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('player_unlocked_elements')) {
            Schema::create('player_unlocked_elements', function (Blueprint $table): void {
                $table->uuid('player_id');
                $table->string('element_symbol', 4);
                $table->timestampTz('unlocked_at')->useCurrent();
                $table->primary(['player_id', 'element_symbol']);
                $table->foreign('player_id')->references('id')->on('players')->cascadeOnDelete();
                $table->foreign('element_symbol')->references('symbol')->on('elements')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('player_loadouts')) {
            Schema::create('player_loadouts', function (Blueprint $table): void {
                $table->uuid('player_id')->primary();
                $table->string('slot_0_weapon_id', 32)->default('h2o_sword');
                $table->string('slot_1_weapon_id', 32)->nullable();
                $table->smallInteger('active_slot')->default(0);
                $table->timestampTz('updated_at')->useCurrent();
                $table->foreign('player_id')->references('id')->on('players')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('player_achievements')) {
            Schema::create('player_achievements', function (Blueprint $table): void {
                $table->uuid('player_id');
                $table->string('achievement_id', 40);
                $table->timestampTz('unlocked_at')->useCurrent();
                $table->primary(['player_id', 'achievement_id']);
                $table->foreign('player_id')->references('id')->on('players')->cascadeOnDelete();
                $table->foreign('achievement_id')->references('id')->on('achievements')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('player_achievement_stats')) {
            Schema::create('player_achievement_stats', function (Blueprint $table): void {
                $table->uuid('player_id');
                $table->string('stat_key', 40);
                $table->integer('stat_value')->default(0);
                $table->timestampTz('updated_at')->useCurrent();
                $table->primary(['player_id', 'stat_key']);
                $table->foreign('player_id')->references('id')->on('players')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('player_achievement_sets')) {
            Schema::create('player_achievement_sets', function (Blueprint $table): void {
                $table->uuid('player_id');
                $table->string('set_key', 40);
                $table->string('item_value', 64);
                $table->timestampTz('recorded_at')->useCurrent();
                $table->primary(['player_id', 'set_key', 'item_value']);
                $table->foreign('player_id')->references('id')->on('players')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('player_settings')) {
            Schema::create('player_settings', function (Blueprint $table): void {
                $table->uuid('player_id');
                $table->string('device_profile', 24)->default('desktop');
                $table->float('master_volume')->default(1.0);
                $table->float('mouse_sensitivity')->default(0.003);
                $table->smallInteger('touch_controls_mode')->default(0);
                $table->timestampTz('updated_at')->useCurrent();
                $table->primary(['player_id', 'device_profile']);
                $table->foreign('player_id')->references('id')->on('players')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('player_hud_items')) {
            Schema::create('player_hud_items', function (Blueprint $table): void {
                $table->uuid('player_id');
                $table->string('device_profile', 24)->default('desktop');
                $table->string('item_id', 32);
                $table->float('pos_x');
                $table->float('pos_y');
                $table->float('scale')->default(1.0);
                $table->primary(['player_id', 'device_profile', 'item_id']);
                $table->foreign(['player_id', 'device_profile'])
                    ->references(['player_id', 'device_profile'])
                    ->on('player_settings')
                    ->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('battle_runs')) {
            Schema::create('battle_runs', function (Blueprint $table): void {
                $table->id();
                $table->uuid('player_id');
                $table->string('mode', 16);
                $table->string('stage_id', 16)->nullable();
                $table->string('result', 16);
                $table->float('duration_sec');
                $table->integer('damage_taken_count')->default(0);
                $table->smallInteger('enemies_defeated')->default(0);
                $table->smallInteger('total_enemies')->default(0);
                $table->string('slot_0_weapon_id', 32)->nullable();
                $table->string('slot_1_weapon_id', 32)->nullable();
                $table->timestampTz('played_at')->useCurrent();
                $table->foreign('player_id')->references('id')->on('players')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('config_releases')) {
            Schema::create('config_releases', function (Blueprint $table): void {
                $table->increments('version');
                $table->text('changelog')->nullable();
                $table->char('manifest_hash', 64);
                $table->integer('total_assets_count')->default(0);
                $table->bigInteger('total_assets_bytes')->default(0);
                $table->json('snapshot_json');
                $table->foreignId('published_by')->nullable()->constrained('admin_users')->nullOnDelete();
                $table->timestampTz('published_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('admin_audit_logs')) {
            Schema::create('admin_audit_logs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('admin_user_id')->nullable()->constrained('admin_users')->nullOnDelete();
                $table->string('action', 24);
                $table->string('entity_type', 40);
                $table->string('entity_id', 64)->nullable();
                $table->json('before_json')->nullable();
                $table->json('after_json')->nullable();
                $table->timestampTz('created_at')->useCurrent();
            });
        }

        $this->hardenPostgresTables();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Intentionally left non-destructive for shared Supabase schema tables.
    }

    private function hardenPostgresTables(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $laravelTables = [
            'users',
            'password_reset_tokens',
            'sessions',
            'cache',
            'cache_locks',
            'jobs',
            'job_batches',
            'failed_jobs',
            'personal_access_tokens',
            'migrations',
        ];

        foreach ($laravelTables as $table) {
            if (Schema::hasTable($table)) {
                DB::statement("ALTER TABLE public.{$table} ENABLE ROW LEVEL SECURITY");
                DB::statement("REVOKE ALL ON TABLE public.{$table} FROM anon, authenticated");
            }
        }
    }
};
