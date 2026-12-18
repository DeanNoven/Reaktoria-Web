<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use App\Models\CampaignStage;
use App\Models\Golem;
use App\Models\PlayerBaseStat;
use App\Models\Weapon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ReactoriaSeeder extends Seeder
{
    /**
     * Seed baseline Reactoria master data mirroring Godot's static scripts.
     */
    public function run(): void
    {
        AppSetting::query()->updateOrInsert(
            ['id' => 1],
            [
                'maintenance_mode' => false,
                'maintenance_message' => '',
                'min_client_version' => '1.0.0',
                'announcement_text' => '',
                'admin_access_code_hash' => Hash::make((string) config('services.reactoria.default_admin_code', '0903')),
                'updated_at' => now(),
            ]
        );

        PlayerBaseStat::query()->updateOrInsert(
            ['id' => 1],
            [
                'max_health' => 100.0,
                'base_attack_power' => 45.0,
                'attack_reach' => 2.0,
                'walk_speed' => 5.0,
                'sprint_speed' => 8.5,
                'jump_velocity' => 7.0,
                'dodge_speed' => 10.0,
                'dodge_duration' => 0.65,
                'dodge_cooldown' => 0.5,
                'gun_max_ammo' => 10,
                'updated_at' => now(),
            ]
        );

        $this->seedStatusEffects();
        $this->seedElements();
        $this->seedProfileMetadata();
        $this->seedGolems();
        $this->seedWeapons();
        $this->seedMatchupsAndReactions();
        $this->seedCampaignStages();
        $this->seedAchievements();
    }

    private function seedStatusEffects(): void
    {
        $effects = [
            ['id' => 'wet', 'label' => 'BASAH', 'color_hex' => '#4dd1ff', 'description' => 'Target basah dan rentan terhadap api atau reaksi termal.'],
            ['id' => 'burn', 'label' => 'TERBAKAR', 'color_hex' => '#ff6b26', 'description' => 'Target terbakar dengan damage api berkelanjutan.'],
            ['id' => 'acid', 'label' => 'KOROSI', 'color_hex' => '#59ff73', 'description' => 'Asam mengikis pertahanan target dan memberi damage berkala.'],
            ['id' => 'alkali', 'label' => 'KAUSTIK', 'color_hex' => '#ffd959', 'description' => 'Basa kaustik menandai target untuk reaksi netralisasi.'],
            ['id' => 'brittle', 'label' => 'RAPUH', 'color_hex' => '#ffa64d', 'description' => 'Struktur target menjadi rapuh terhadap benturan atau hidrolisis.'],
        ];

        foreach ($effects as $effect) {
            DB::table('status_effects')->updateOrInsert(['id' => $effect['id']], $effect);
        }
    }

    private function seedElements(): void
    {
        $elements = [
            ['symbol' => 'H', 'name' => 'Hidrogen (H)', 'description' => 'Unsur kimia paling ringan dengan nomor atom 1.', 'is_starter' => true, 'atomic_number' => 1, 'relative_atomic_mass' => 1.008, 'proton' => 1, 'electron' => 1, 'neutron' => 0, 'electron_configuration' => '1s1', 'phase' => 'Gas', 'melting_point' => -259.2, 'boiling_point' => -252.9, 'density' => 0.000090, 'color_hex' => '#59bfff', 'fallback_res_path' => 'res://assets/ui/campaign/elements/hydrogen.svg', 'sort_order' => 1],
            ['symbol' => 'O', 'name' => 'Oksigen (O)', 'description' => 'Nonlogam reaktif dan oksidator kuat pembentuk air dan oksida.', 'is_starter' => true, 'atomic_number' => 8, 'relative_atomic_mass' => 15.999, 'proton' => 8, 'electron' => 8, 'neutron' => 8, 'electron_configuration' => '[He] 2s2 2p4', 'phase' => 'Gas', 'melting_point' => -218.79, 'boiling_point' => -182.96, 'density' => 0.001429, 'color_hex' => '#73d9f2', 'fallback_res_path' => 'res://assets/ui/campaign/elements/oxygen.svg', 'sort_order' => 2],
            ['symbol' => 'Mg', 'name' => 'Magnesium (Mg)', 'description' => 'Logam alkali tanah ringan yang terbakar dengan nyala terang.', 'is_starter' => true, 'atomic_number' => 12, 'relative_atomic_mass' => 24.305, 'proton' => 12, 'electron' => 12, 'neutron' => 12, 'electron_configuration' => '[Ne] 3s2', 'phase' => 'Padat', 'melting_point' => 650.0, 'boiling_point' => 1090.0, 'density' => 1.738, 'color_hex' => '#e6b359', 'fallback_res_path' => 'res://assets/ui/campaign/elements/magnesium.svg', 'sort_order' => 3],
            ['symbol' => 'C', 'name' => 'Karbon (C)', 'description' => 'Kerangka utama senyawa organik dengan empat ikatan kovalen.', 'is_starter' => true, 'atomic_number' => 6, 'relative_atomic_mass' => 12.011, 'proton' => 6, 'electron' => 6, 'neutron' => 6, 'electron_configuration' => '[He] 2s2 2p2', 'phase' => 'Padat', 'melting_point' => 3550.0, 'boiling_point' => 4027.0, 'density' => 2.267, 'color_hex' => '#ff7333', 'fallback_res_path' => 'res://assets/ui/campaign/elements/carbon.svg', 'sort_order' => 4],
            ['symbol' => 'Na', 'name' => 'Natrium (Na)', 'description' => 'Logam alkali lunak yang bereaksi eksplosif dengan air.', 'is_starter' => false, 'atomic_number' => 11, 'relative_atomic_mass' => 22.990, 'proton' => 11, 'electron' => 11, 'neutron' => 12, 'electron_configuration' => '[Ne] 3s1', 'phase' => 'Padat', 'melting_point' => 97.79, 'boiling_point' => 883.0, 'density' => 0.968, 'color_hex' => '#f2d173', 'fallback_res_path' => 'res://assets/ui/campaign/elements/natrium.svg', 'sort_order' => 5],
            ['symbol' => 'Cl', 'name' => 'Klorin (Cl)', 'description' => 'Halogen oksidator kuat untuk sintesis asam klorida.', 'is_starter' => false, 'atomic_number' => 17, 'relative_atomic_mass' => 35.45, 'proton' => 17, 'electron' => 17, 'neutron' => 18, 'electron_configuration' => '[Ne] 3s2 3p5', 'phase' => 'Gas', 'melting_point' => -101.5, 'boiling_point' => -34.04, 'density' => 0.0032, 'color_hex' => '#66e659', 'fallback_res_path' => 'res://assets/ui/campaign/elements/chlorine.svg', 'sort_order' => 6],
            ['symbol' => 'K', 'name' => 'Kalium (K)', 'description' => 'Logam alkali reaktif pembentuk basa kuat kalium hidroksida.', 'is_starter' => false, 'atomic_number' => 19, 'relative_atomic_mass' => 39.098, 'proton' => 19, 'electron' => 19, 'neutron' => 20, 'electron_configuration' => '[Ar] 4s1', 'phase' => 'Padat', 'melting_point' => 63.5, 'boiling_point' => 759.0, 'density' => 0.862, 'color_hex' => '#d999ff', 'fallback_res_path' => 'res://assets/ui/campaign/elements/kalium.svg', 'sort_order' => 7],
            ['symbol' => 'F', 'name' => 'Fluorin (F)', 'description' => 'Halogen paling elektronegatif dan reaktif dalam tabel periodik.', 'is_starter' => false, 'atomic_number' => 9, 'relative_atomic_mass' => 18.998, 'proton' => 9, 'electron' => 9, 'neutron' => 10, 'electron_configuration' => '[He] 2s2 2p5', 'phase' => 'Gas', 'melting_point' => -219.67, 'boiling_point' => -188.11, 'density' => 0.001696, 'color_hex' => '#4df2d9', 'fallback_res_path' => 'res://assets/ui/campaign/elements/fluoin.svg', 'sort_order' => 8],
        ];

        foreach ($elements as $element) {
            DB::table('elements')->updateOrInsert(
                ['symbol' => $element['symbol']],
                array_merge($element, ['is_active' => true, 'updated_at' => now()])
            );
        }
    }

    private function seedProfileMetadata(): void
    {
        $titles = [
            ['label' => 'Alkemis Pemula', 'sort_order' => 1],
            ['label' => 'Penempa Unsur', 'sort_order' => 2],
            ['label' => 'Peracik Reaksi', 'sort_order' => 3],
            ['label' => 'Penjelajah Arena', 'sort_order' => 4],
            ['label' => 'Pemburu Golem', 'sort_order' => 5],
            ['label' => 'Cendekia Kimia', 'sort_order' => 6],
        ];

        foreach ($titles as $title) {
            DB::table('profile_titles')->updateOrInsert(
                ['label' => $title['label']],
                ['sort_order' => $title['sort_order'], 'is_active' => true]
            );
        }

        $emblems = [
            ['id' => 'flask', 'label' => 'Labu Alkimia', 'element_symbol' => null, 'fallback_res_path' => 'res://assets/ui/campaign/elements/alchemy_flask.svg', 'color_hex' => '#66b8a6', 'sort_order' => 1],
            ['id' => 'H', 'label' => 'Hidrogen', 'element_symbol' => 'H', 'fallback_res_path' => 'res://assets/ui/campaign/elements/hydrogen.svg', 'color_hex' => '#59bfff', 'sort_order' => 2],
            ['id' => 'O', 'label' => 'Oksigen', 'element_symbol' => 'O', 'fallback_res_path' => 'res://assets/ui/campaign/elements/oxygen.svg', 'color_hex' => '#73d9f2', 'sort_order' => 3],
            ['id' => 'Mg', 'label' => 'Magnesium', 'element_symbol' => 'Mg', 'fallback_res_path' => 'res://assets/ui/campaign/elements/magnesium.svg', 'color_hex' => '#e6b359', 'sort_order' => 4],
            ['id' => 'C', 'label' => 'Karbon', 'element_symbol' => 'C', 'fallback_res_path' => 'res://assets/ui/campaign/elements/carbon.svg', 'color_hex' => '#ff7333', 'sort_order' => 5],
            ['id' => 'K', 'label' => 'Kalium', 'element_symbol' => 'K', 'fallback_res_path' => 'res://assets/ui/campaign/elements/kalium.svg', 'color_hex' => '#d999ff', 'sort_order' => 6],
            ['id' => 'Cl', 'label' => 'Klorin', 'element_symbol' => 'Cl', 'fallback_res_path' => 'res://assets/ui/campaign/elements/chlorine.svg', 'color_hex' => '#66e659', 'sort_order' => 7],
            ['id' => 'Na', 'label' => 'Natrium', 'element_symbol' => 'Na', 'fallback_res_path' => 'res://assets/ui/campaign/elements/natrium.svg', 'color_hex' => '#f2d173', 'sort_order' => 8],
            ['id' => 'F', 'label' => 'Fluorin', 'element_symbol' => 'F', 'fallback_res_path' => 'res://assets/ui/campaign/elements/fluoin.svg', 'color_hex' => '#4df2d9', 'sort_order' => 9],
        ];

        foreach ($emblems as $emblem) {
            DB::table('profile_emblems')->updateOrInsert(
                ['id' => $emblem['id']],
                array_merge($emblem, ['is_active' => true])
            );
        }
    }

    private function seedGolems(): void
    {
        $golems = [
            ['id' => 'GolemEarth', 'element_code' => 0, 'element_name' => 'EARTH', 'title' => 'Mossback Colossus [Earth]', 'element_color_hex' => '#73d959', 'max_health' => 300.0, 'attack_damage' => 35.0, 'attack_cooldown' => 0.5, 'attack_range' => 1.5, 'detection_range' => 10.0, 'patrol_range' => 5.0, 'special_attack_damage' => 35.0, 'special_attack_cooldown' => 7.0, 'special_attack_range' => 4.5, 'walk_speed' => 2.4, 'chase_speed' => 3.0, 'rotation_speed' => 4.5, 'spawn_x' => 18.0, 'spawn_y' => 0.4, 'spawn_z' => 12.0, 'fallback_scene_path' => 'res://scenes/golem_earth.tscn'],
            ['id' => 'GolemIce', 'element_code' => 1, 'element_name' => 'ICE', 'title' => 'Frostcrag Colossus [Ice]', 'element_color_hex' => '#66d9ff', 'max_health' => 260.0, 'attack_damage' => 30.0, 'attack_cooldown' => 0.5, 'attack_range' => 1.5, 'detection_range' => 10.0, 'patrol_range' => 5.0, 'special_attack_damage' => 36.0, 'special_attack_cooldown' => 7.0, 'special_attack_range' => 4.5, 'walk_speed' => 2.4, 'chase_speed' => 3.0, 'rotation_speed' => 4.5, 'spawn_x' => 0.0, 'spawn_y' => 0.5, 'spawn_z' => 25.0, 'fallback_scene_path' => 'res://scenes/golem_ice.tscn'],
            ['id' => 'GolemLava', 'element_code' => 2, 'element_name' => 'LAVA', 'title' => 'Molten Titan [Lava]', 'element_color_hex' => '#ff7326', 'max_health' => 320.0, 'attack_damage' => 21.0, 'attack_cooldown' => 0.5, 'attack_range' => 1.5, 'detection_range' => 10.0, 'patrol_range' => 5.0, 'special_attack_damage' => 38.0, 'special_attack_cooldown' => 7.0, 'special_attack_range' => 4.5, 'walk_speed' => 2.4, 'chase_speed' => 3.0, 'rotation_speed' => 4.5, 'spawn_x' => -18.0, 'spawn_y' => 0.4, 'spawn_z' => 10.0, 'fallback_scene_path' => 'res://scenes/golem_lava.tscn'],
            ['id' => 'GolemLightning', 'element_code' => 3, 'element_name' => 'LIGHTNING', 'title' => 'Stormheart Golem [Lightning]', 'element_color_hex' => '#ffe640', 'max_health' => 240.0, 'attack_damage' => 22.0, 'attack_cooldown' => 0.5, 'attack_range' => 1.5, 'detection_range' => 10.0, 'patrol_range' => 5.0, 'special_attack_damage' => 40.0, 'special_attack_cooldown' => 7.0, 'special_attack_range' => 4.5, 'walk_speed' => 2.4, 'chase_speed' => 5.0, 'rotation_speed' => 4.5, 'spawn_x' => -15.0, 'spawn_y' => 0.5, 'spawn_z' => -15.0, 'fallback_scene_path' => 'res://scenes/golem_lightning.tscn'],
            ['id' => 'GolemWind', 'element_code' => 4, 'element_name' => 'WIND', 'title' => 'Cyan Tempest [Wind]', 'element_color_hex' => '#4df2d9', 'max_health' => 220.0, 'attack_damage' => 28.0, 'attack_cooldown' => 0.5, 'attack_range' => 1.5, 'detection_range' => 10.0, 'patrol_range' => 5.0, 'special_attack_damage' => 32.0, 'special_attack_cooldown' => 7.0, 'special_attack_range' => 4.5, 'walk_speed' => 2.8, 'chase_speed' => 4.8, 'rotation_speed' => 4.5, 'spawn_x' => 14.0, 'spawn_y' => 0.4, 'spawn_z' => -12.0, 'fallback_scene_path' => 'res://scenes/golem_wind.tscn'],
        ];

        foreach ($golems as $golem) {
            Golem::query()->updateOrCreate(['id' => $golem['id']], array_merge($golem, ['is_active' => true]));
        }
    }

    private function seedWeapons(): void
    {
        $weapons = [
            ['id' => 'h2o_sword', 'weapon_type' => 'sword', 'name' => 'Aqua Saber', 'formula' => 'H₂O', 'description' => 'Pedang air yang membelah musuh dan membasahi target.', 'chem_class' => 'water', 'status_effect_id' => 'wet', 'status_duration' => 6.0, 'status_dps' => 0.0, 'base_damage_mult' => 1.0, 'color_hex' => '#33b3ff', 'trail_color_hex' => '#33d9ff', 'particle_color_hex' => '#4de6ff', 'fallback_scene_path' => 'res://scenes/weapons/sword_h2o.tscn', 'bone_attachment' => null, 'sort_order' => 1, 'elements' => ['H', 'O']],
            ['id' => 'koh_bow', 'weapon_type' => 'bow', 'name' => 'Crystal Bow', 'formula' => 'KOH', 'description' => 'Busur kristal basa yang menandai musuh dengan efek kaustik dari jauh.', 'chem_class' => 'base', 'status_effect_id' => 'alkali', 'status_duration' => 6.0, 'status_dps' => 0.0, 'base_damage_mult' => 1.0, 'color_hex' => '#cc80ff', 'trail_color_hex' => '#d973ff', 'particle_color_hex' => '#e68cff', 'fallback_scene_path' => 'res://scenes/weapons/bow_koh.tscn', 'bone_attachment' => 'LeftHand', 'sort_order' => 2, 'elements' => ['K', 'O', 'H']],
            ['id' => 'hcl_gun', 'weapon_type' => 'gun', 'name' => 'Acid Mist Musket', 'formula' => 'HCl', 'description' => 'Senapan kabut asam yang mengikis pertahanan dan memicu korosi.', 'chem_class' => 'acid', 'status_effect_id' => 'acid', 'status_duration' => 6.0, 'status_dps' => 5.0, 'base_damage_mult' => 1.0, 'color_hex' => '#33ff66', 'trail_color_hex' => '#40ff59', 'particle_color_hex' => '#59ff73', 'fallback_scene_path' => 'res://scenes/weapons/gun_hcl.tscn', 'bone_attachment' => 'RightHand', 'sort_order' => 3, 'elements' => ['H', 'Cl']],
            ['id' => 'mgo_hammer', 'weapon_type' => 'hammer', 'name' => 'Magnesium Warhammer', 'formula' => 'MgO', 'description' => 'Palu magnesium oksida yang membuat target rapuh terhadap hantaman.', 'chem_class' => 'oxide', 'status_effect_id' => 'brittle', 'status_duration' => 5.0, 'status_dps' => 0.0, 'base_damage_mult' => 1.0, 'color_hex' => '#ff9933', 'trail_color_hex' => '#ff9926', 'particle_color_hex' => '#ffbf33', 'fallback_scene_path' => 'res://scenes/weapons/hammer_mgo.tscn', 'bone_attachment' => null, 'sort_order' => 4, 'elements' => ['Mg', 'O']],
            ['id' => 'naoh_spear', 'weapon_type' => 'spear', 'name' => 'Caustic Spear', 'formula' => 'NaOH', 'description' => 'Tombak basa kaustik yang melemahkan daya serang musuh.', 'chem_class' => 'base', 'status_effect_id' => 'alkali', 'status_duration' => 6.0, 'status_dps' => 0.0, 'base_damage_mult' => 1.0, 'color_hex' => '#ffd94d', 'trail_color_hex' => '#ffe040', 'particle_color_hex' => '#fff266', 'fallback_scene_path' => 'res://scenes/weapons/spear_naoh.tscn', 'bone_attachment' => null, 'sort_order' => 5, 'elements' => ['Na', 'O', 'H']],
            ['id' => 'c10h8_sword', 'weapon_type' => 'sword', 'name' => 'Naphtha Blade', 'formula' => 'C₁₀H₈', 'description' => 'Pedang naftalena yang menyulut api bakar berkelanjutan pada musuh.', 'chem_class' => 'fire', 'status_effect_id' => 'burn', 'status_duration' => 4.0, 'status_dps' => 6.0, 'base_damage_mult' => 1.0, 'color_hex' => '#ff4d4d', 'trail_color_hex' => '#ff4033', 'particle_color_hex' => '#ff6626', 'fallback_scene_path' => 'res://scenes/weapons/sword_c10h8.tscn', 'bone_attachment' => null, 'sort_order' => 6, 'elements' => ['C', 'H']],
            ['id' => 'c3h8_hammer', 'weapon_type' => 'hammer', 'name' => 'Combustion Warhammer', 'formula' => 'C₃H₈', 'description' => 'Palu propana pembakaran yang meledakkan target yang sudah terbakar.', 'chem_class' => 'combustion', 'status_effect_id' => 'burn', 'status_duration' => 4.0, 'status_dps' => 5.0, 'base_damage_mult' => 1.0, 'color_hex' => '#ff731a', 'trail_color_hex' => '#ff731a', 'particle_color_hex' => '#ff8c26', 'fallback_scene_path' => 'res://scenes/weapons/hammer_c3h8.tscn', 'bone_attachment' => null, 'sort_order' => 7, 'elements' => ['C', 'H']],
            ['id' => 'cif3_spear', 'weapon_type' => 'spear', 'name' => 'Fluorine Spear', 'formula' => 'ClF₃', 'description' => 'Tombak oksidator hiper-reaktif yang menembus seluruh ketahanan elemen.', 'chem_class' => 'oxidizer', 'status_effect_id' => 'burn', 'status_duration' => 4.0, 'status_dps' => 8.0, 'base_damage_mult' => 1.0, 'color_hex' => '#33e6cc', 'trail_color_hex' => '#26f2d9', 'particle_color_hex' => '#40ffe6', 'fallback_scene_path' => 'res://scenes/weapons/spear_cif3.tscn', 'bone_attachment' => null, 'sort_order' => 8, 'elements' => ['Cl', 'F']],
        ];

        foreach ($weapons as $weapon) {
            $elements = $weapon['elements'];
            unset($weapon['elements']);

            Weapon::query()->updateOrCreate(['id' => $weapon['id']], array_merge($weapon, ['is_active' => true]));

            foreach ($elements as $symbol) {
                DB::table('weapon_elements')->updateOrInsert([
                    'weapon_id' => $weapon['id'],
                    'element_symbol' => $symbol,
                ], []);
            }
        }
    }

    private function seedMatchupsAndReactions(): void
    {
        $matchups = [
            ['water', 'LAVA', 1.6], ['water', 'LIGHTNING', 1.35], ['water', 'ICE', 0.75],
            ['fire', 'ICE', 1.6], ['fire', 'WIND', 1.35], ['fire', 'LAVA', 0.7],
            ['combustion', 'ICE', 1.6], ['combustion', 'WIND', 1.35], ['combustion', 'LAVA', 0.7],
            ['acid', 'EARTH', 1.6], ['acid', 'ICE', 1.25],
            ['base', 'EARTH', 1.35], ['base', 'LAVA', 1.25], ['base', 'ICE', 1.2],
            ['oxide', 'LIGHTNING', 1.45], ['oxide', 'EARTH', 1.35],
            ['oxidizer', 'EARTH', 1.4], ['oxidizer', 'ICE', 1.4], ['oxidizer', 'LIGHTNING', 1.4], ['oxidizer', 'WIND', 1.4], ['oxidizer', 'LAVA', 1.15],
        ];

        foreach ($matchups as [$chemClass, $golemElement, $mult]) {
            DB::table('element_matchups')->updateOrInsert(
                ['chem_class' => $chemClass, 'golem_element' => $golemElement],
                ['damage_multiplier' => $mult, 'updated_at' => now()]
            );
        }

        $reactions = [
            ['primer_status_id' => 'acid', 'incoming_chem_class' => 'base', 'reaction_name' => 'NETRALISASI!', 'bonus_damage' => 45.0, 'damage_multiplier' => 1.0, 'aoe_radius' => 3.5, 'causes_stagger' => true, 'keep_status_id' => null, 'color_hex' => '#66ff8c'],
            ['primer_status_id' => 'alkali', 'incoming_chem_class' => 'acid', 'reaction_name' => 'NETRALISASI!', 'bonus_damage' => 45.0, 'damage_multiplier' => 1.0, 'aoe_radius' => 3.5, 'causes_stagger' => true, 'keep_status_id' => null, 'color_hex' => '#66ff8c'],
            ['primer_status_id' => 'wet', 'incoming_chem_class' => 'fire', 'reaction_name' => 'UAP TERMAL!', 'bonus_damage' => 38.0, 'damage_multiplier' => 1.35, 'aoe_radius' => 0.0, 'causes_stagger' => false, 'keep_status_id' => null, 'color_hex' => '#b3ebff'],
            ['primer_status_id' => 'wet', 'incoming_chem_class' => 'combustion', 'reaction_name' => 'UAP TERMAL!', 'bonus_damage' => 38.0, 'damage_multiplier' => 1.35, 'aoe_radius' => 0.0, 'causes_stagger' => false, 'keep_status_id' => null, 'color_hex' => '#b3ebff'],
            ['primer_status_id' => 'burn', 'incoming_chem_class' => 'water', 'reaction_name' => 'UAP TERMAL!', 'bonus_damage' => 38.0, 'damage_multiplier' => 1.35, 'aoe_radius' => 0.0, 'causes_stagger' => false, 'keep_status_id' => null, 'color_hex' => '#b3ebff'],
            ['primer_status_id' => 'wet', 'incoming_chem_class' => 'oxide', 'reaction_name' => 'HIDROLISIS!', 'bonus_damage' => 40.0, 'damage_multiplier' => 1.0, 'aoe_radius' => 0.0, 'causes_stagger' => true, 'keep_status_id' => null, 'color_hex' => '#59f2e6'],
            ['primer_status_id' => 'wet', 'incoming_chem_class' => 'oxidizer', 'reaction_name' => 'HIDROLISIS!', 'bonus_damage' => 40.0, 'damage_multiplier' => 1.0, 'aoe_radius' => 0.0, 'causes_stagger' => true, 'keep_status_id' => null, 'color_hex' => '#59f2e6'],
            ['primer_status_id' => 'brittle', 'incoming_chem_class' => 'water', 'reaction_name' => 'HIDROLISIS!', 'bonus_damage' => 40.0, 'damage_multiplier' => 1.0, 'aoe_radius' => 0.0, 'causes_stagger' => true, 'keep_status_id' => null, 'color_hex' => '#59f2e6'],
            ['primer_status_id' => 'burn', 'incoming_chem_class' => 'combustion', 'reaction_name' => 'DETONASI!', 'bonus_damage' => 35.0, 'damage_multiplier' => 1.0, 'aoe_radius' => 3.5, 'causes_stagger' => false, 'keep_status_id' => null, 'color_hex' => '#ff8526'],
            ['primer_status_id' => 'burn', 'incoming_chem_class' => 'oxidizer', 'reaction_name' => 'DETONASI!', 'bonus_damage' => 35.0, 'damage_multiplier' => 1.0, 'aoe_radius' => 3.5, 'causes_stagger' => false, 'keep_status_id' => null, 'color_hex' => '#ff8526'],
            ['primer_status_id' => 'acid', 'incoming_chem_class' => 'oxidizer', 'reaction_name' => 'GAS KOROSIF!', 'bonus_damage' => 32.0, 'damage_multiplier' => 1.0, 'aoe_radius' => 0.0, 'causes_stagger' => false, 'keep_status_id' => 'acid', 'color_hex' => '#a6ff4d'],
        ];

        foreach ($reactions as $rx) {
            DB::table('chain_reactions')->updateOrInsert(
                ['primer_status_id' => $rx['primer_status_id'], 'incoming_chem_class' => $rx['incoming_chem_class']],
                array_merge($rx, ['is_active' => true, 'updated_at' => now()])
            );
        }
    }

    private function seedCampaignStages(): void
    {
        $stages = [
            ['id' => 'stage_1', 'stage_number' => 1, 'title' => 'Gerbang Lembah', 'location' => 'Jembatan Lembah Awal', 'map_u' => 0.408, 'map_v' => 0.688, 'enemy_summary' => '1x Golem Tanah', 'hp_scale' => 0.85, 'damage_scale' => 0.90, 'reward_label' => 'Unsur Na (Natrium - Tombak NaOH)', 'chemistry_hint' => 'Golem Tanah peka terhadap MgO, Asam, dan Basa. Latih kombo serta [RMB] Parry.', 'enemies' => ['GolemEarth'], 'rewards' => ['Na']],
            ['id' => 'stage_2', 'stage_number' => 2, 'title' => 'Lembah Kristal', 'location' => 'Reruntuhan Kristal Aether', 'map_u' => 0.342, 'map_v' => 0.492, 'enemy_summary' => '1x Golem Es', 'hp_scale' => 0.95, 'damage_scale' => 0.95, 'reward_label' => 'Unsur Cl (Klorin - Musket HCl)', 'chemistry_hint' => 'Es lemah terhadap Api/Pembakaran (C₁₀H₈, C₃H₈), tetapi menahan Air (H₂O).', 'enemies' => ['GolemIce'], 'rewards' => ['Cl']],
            ['id' => 'stage_3', 'stage_number' => 3, 'title' => 'Belokan Senja', 'location' => 'Padang Pohon Kuning', 'map_u' => 0.525, 'map_v' => 0.778, 'enemy_summary' => 'Golem Angin + Golem Tanah', 'hp_scale' => 0.95, 'damage_scale' => 0.95, 'reward_label' => 'Unsur K (Kalium - Busur KOH)', 'chemistry_hint' => 'Manfaatkan 2 slot senjata ([Q]): HCl Korosi lalu NaOH memicu ledakan Netralisasi!', 'enemies' => ['GolemWind', 'GolemEarth'], 'rewards' => ['K']],
            ['id' => 'stage_4', 'stage_number' => 4, 'title' => 'Jurang Belerang', 'location' => 'Ngarai Batu Timur', 'map_u' => 0.690, 'map_v' => 0.730, 'enemy_summary' => 'Golem Lava + Golem Es', 'hp_scale' => 1.0, 'damage_scale' => 1.0, 'reward_label' => 'Unsur F (Fluorin - Tombak ClF₃)', 'chemistry_hint' => 'Padukan H₂O untuk membasahi Lava dan Api untuk Es, atau picu reaksi Uap Termal.', 'enemies' => ['GolemLava', 'GolemIce'], 'rewards' => ['F']],
            ['id' => 'stage_5', 'stage_number' => 5, 'title' => 'Tebing Badai', 'location' => 'Jalur Tebing Tengah', 'map_u' => 0.730, 'map_v' => 0.595, 'enemy_summary' => 'Golem Petir + Golem Angin', 'hp_scale' => 1.10, 'damage_scale' => 1.05, 'reward_label' => 'Akses Puncak Kastil (Stage 6)', 'chemistry_hint' => 'ClF₃ menembus semua ketahanan elemen, sedangkan MgO sangat efektif pada Petir.', 'enemies' => ['GolemLightning', 'GolemWind'], 'rewards' => []],
            ['id' => 'stage_6', 'stage_number' => 6, 'title' => 'Puncak Kastil Reactoria', 'location' => 'Benteng Utama Reactoria', 'map_u' => 0.715, 'map_v' => 0.352, 'enemy_summary' => '5 Golem Elemen (Pertarungan Puncak)', 'hp_scale' => 1.15, 'damage_scale' => 1.10, 'reward_label' => 'Penakluk Benteng Reactoria', 'chemistry_hint' => 'Kunci target dengan [MMB/X] dan manfaatkan reaksi berantai AoE (Netralisasi / Detonasi).', 'enemies' => ['GolemEarth', 'GolemIce', 'GolemWind', 'GolemLava', 'GolemLightning'], 'rewards' => []],
        ];

        foreach ($stages as $stage) {
            $enemies = $stage['enemies'];
            $rewards = $stage['rewards'];
            unset($stage['enemies'], $stage['rewards']);

            CampaignStage::query()->updateOrCreate(['id' => $stage['id']], array_merge($stage, ['is_active' => true]));

            foreach ($enemies as $idx => $golemId) {
                DB::table('stage_enemies')->updateOrInsert(
                    ['stage_id' => $stage['id'], 'golem_id' => $golemId],
                    ['spawn_order' => $idx + 1]
                );
            }

            foreach ($rewards as $symbol) {
                DB::table('stage_element_rewards')->updateOrInsert([
                    'stage_id' => $stage['id'],
                    'element_symbol' => $symbol,
                ], []);
            }
        }
    }

    private function seedAchievements(): void
    {
        $achievements = [
            ['id' => 'first_spark', 'title' => 'Langkah Pertama Alkemis', 'description' => 'Taklukkan Stage 1 (Gerbang Lembah) pada mode Campaign.', 'category' => 'Campaign', 'target_value' => 1, 'tracking_type' => 'manual', 'tracking_key' => null, 'is_secret' => false, 'color_hex' => '#66b8a6', 'sort_order' => 1],
            ['id' => 'element_collector', 'title' => 'Kolektor Tabel Periodik', 'description' => 'Buka seluruh 8 unsur kimia dalam mode Campaign.', 'category' => 'Campaign', 'target_value' => 8, 'tracking_type' => 'element_count', 'tracking_key' => null, 'is_secret' => false, 'color_hex' => '#59d9f2', 'sort_order' => 2],
            ['id' => 'castle_conqueror', 'title' => 'Penakluk Benteng Reactoria', 'description' => 'Selesaikan Stage 6 (Puncak Kastil Reactoria).', 'category' => 'Campaign', 'target_value' => 1, 'tracking_type' => 'manual', 'tracking_key' => null, 'is_secret' => false, 'color_hex' => '#f2c752', 'sort_order' => 3],
            ['id' => 'alchemist_arsenal', 'title' => 'Pandai Besi Alkimia', 'description' => 'Racik seluruh 8 senjata kimia di meja alkimia.', 'category' => 'Alkimia', 'target_value' => 8, 'tracking_type' => 'set', 'tracking_key' => 'crafted_weapons', 'is_secret' => false, 'color_hex' => '#d98cff', 'sort_order' => 4],
            ['id' => 'isomer_explorer', 'title' => 'Rahasia Isomer Karbon', 'description' => 'Pilih kedua senjata isomer dari unsur C + H (C₁₀H₈ dan C₃H₈).', 'category' => 'Alkimia', 'target_value' => 2, 'tracking_type' => 'set', 'tracking_key' => 'isomers_seen', 'is_secret' => false, 'color_hex' => '#ff7333', 'sort_order' => 5],
            ['id' => 'dual_reaction_prep', 'title' => 'Ahli Strategi Dua Slot', 'description' => 'Bawa 2 senjata yang saling memicu reaksi kimia berantai ke arena.', 'category' => 'Alkimia', 'target_value' => 1, 'tracking_type' => 'manual', 'tracking_key' => null, 'is_secret' => false, 'color_hex' => '#73e6c7', 'sort_order' => 6],
            ['id' => 'chain_initiate', 'title' => 'Katalisator Pemula', 'description' => 'Picu Reaksi Kimia Berantai pertamamu di arena.', 'category' => 'Reaksi', 'target_value' => 1, 'tracking_type' => 'stat', 'tracking_key' => 'reactions', 'is_secret' => false, 'color_hex' => '#66ff8c', 'sort_order' => 7],
            ['id' => 'reaction_scientist', 'title' => 'Maestro Reaksi Berantai', 'description' => 'Picu seluruh 5 jenis Reaksi Kimia Berantai yang berbeda.', 'category' => 'Reaksi', 'target_value' => 5, 'tracking_type' => 'set', 'tracking_key' => 'reaction_types', 'is_secret' => false, 'color_hex' => '#59f2e6', 'sort_order' => 8],
            ['id' => 'explosive_chemist', 'title' => 'Ahli Ledakan Reaktif', 'description' => 'Picu total 15 kali Reaksi Kimia Berantai.', 'category' => 'Reaksi', 'target_value' => 15, 'tracking_type' => 'stat', 'tracking_key' => 'reactions', 'is_secret' => false, 'color_hex' => '#ff8526', 'sort_order' => 9],
            ['id' => 'silent_corrosion', 'title' => 'Kematian Perlahan', 'description' => 'Kalahkan Golem menggunakan damage berkelanjutan (Terbakar atau Korosi).', 'category' => 'Reaksi', 'target_value' => 1, 'tracking_type' => 'manual', 'tracking_key' => null, 'is_secret' => false, 'color_hex' => '#a6ff4d', 'sort_order' => 10],
            ['id' => 'iron_parry', 'title' => 'Tangkisan Sempurna', 'description' => 'Berhasil melakukan Parry serangan Golem sebanyak 5 kali.', 'category' => 'Pertarungan', 'target_value' => 5, 'tracking_type' => 'stat', 'tracking_key' => 'parries', 'is_secret' => false, 'color_hex' => '#73fae6', 'sort_order' => 11],
            ['id' => 'phantom_dodge', 'title' => 'Bayangan Tak Tersentuh', 'description' => 'Hindari serangan Golem tepat pada jendela Dodge sebanyak 5 kali.', 'category' => 'Pertarungan', 'target_value' => 5, 'tracking_type' => 'stat', 'tracking_key' => 'dodge_evades', 'is_secret' => false, 'color_hex' => '#bfe0ff', 'sort_order' => 12],
            ['id' => 'weakness_exploiter', 'title' => 'Pembaca Kelemahan', 'description' => 'Hantam Golem dengan kelemahan elemen (EFEKTIF!) sebanyak 20 kali.', 'category' => 'Pertarungan', 'target_value' => 20, 'tracking_type' => 'stat', 'tracking_key' => 'effective_hits', 'is_secret' => false, 'color_hex' => '#73ff99', 'sort_order' => 13],
            ['id' => 'untouchable_victor', 'title' => 'Alkemis Tanpa Cela', 'description' => 'Menangkan pertarungan arena tanpa menerima serangan satu pun.', 'category' => 'Tantangan', 'target_value' => 1, 'tracking_type' => 'manual', 'tracking_key' => null, 'is_secret' => false, 'color_hex' => '#ffd959', 'sort_order' => 14],
            ['id' => 'blitz_alchemist', 'title' => 'Reaksi Kilat', 'description' => 'Kalahkan seluruh 5 Golem sekaligus (Stage 6 atau Creative) di bawah 90 detik.', 'category' => 'Tantangan', 'target_value' => 1, 'tracking_type' => 'manual', 'tracking_key' => null, 'is_secret' => false, 'color_hex' => '#ffb840', 'sort_order' => 15],
            ['id' => 'gravity_test', 'title' => 'Uji Gravitasi', 'description' => 'Terjatuh keluar batas arena untuk pertama kalinya.', 'category' => 'Rahasia', 'target_value' => 1, 'tracking_type' => 'manual', 'tracking_key' => null, 'is_secret' => true, 'color_hex' => '#e0738c', 'sort_order' => 16],
        ];

        foreach ($achievements as $ach) {
            DB::table('achievements')->updateOrInsert(
                ['id' => $ach['id']],
                array_merge($ach, ['is_active' => true, 'updated_at' => now()])
            );
        }
    }
}
