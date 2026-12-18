<x-layouts.app title="Admin Panel • Reaktoria">
    <div class="min-h-screen flex flex-col bg-[#F5F0E3] text-[#2E1B0E]">
        <!-- Top Admin Bar -->
        <header class="bg-[#1E2E36] text-[#FAF5E8] border-b-2 border-[#3A5260]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <x-ui.logo size="sm" href="{{ url('/') }}" />
                    <div class="border-l border-[#3A5260] pl-3">
                        <span class="block font-display text-sm sm:text-base font-bold uppercase tracking-wider text-[#FAF5E8]">
                            Admin Panel
                        </span>
                        <span class="block font-mono text-[11px] text-[#9CD5E6]">
                            Config v{{ $summary['latest_config_version'] }} • Players: {{ $summary['players_total'] }} • Runs: {{ $summary['battle_runs_total'] }}
                        </span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a
                        href="{{ url('/') }}"
                        class="min-h-11 inline-flex items-center px-3.5 py-2 rounded-lg border border-[#3A5260] bg-[#273A44] text-xs font-semibold text-[#FAF5E8] hover:bg-[#314855] focus:outline-none focus:ring-2 focus:ring-[#E3B44C]"
                    >
                        Lihat Website
                    </a>

                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button
                            type="submit"
                            class="min-h-11 inline-flex items-center px-3.5 py-2 rounded-lg border border-[#8E341E] bg-[#C85A3D] text-xs font-display font-bold uppercase tracking-wider text-white hover:bg-[#B24E33] cursor-pointer focus:outline-none focus:ring-2 focus:ring-[#E3B44C]"
                        >
                            Kunci Panel
                        </button>
                    </form>
                </div>
            </div>

            <!-- Navigation Tabs -->
            <nav aria-label="Menu Admin Panel" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-wrap gap-1.5 pb-3">
                @php
                    $tabs = [
                        'players' => 'Profil Player',
                        'golems' => 'Golem & Stage',
                        'weapons' => 'Senjata & Stat Player',
                        'publish' => 'Publish & Kode Akses',
                    ];
                @endphp
                @foreach ($tabs as $key => $label)
                    <a
                        href="{{ route('admin.dashboard', ['tab' => $key]) }}"
                        class="min-h-11 inline-flex items-center px-4 py-2 rounded-lg text-xs sm:text-sm font-display font-bold uppercase tracking-wider transition-colors focus:outline-none focus:ring-2 focus:ring-[#E3B44C] {{ $tab === $key ? 'bg-[#FAF5E8] text-[#19452C]' : 'bg-[#273A44] text-[#DFCDB2] hover:text-white hover:bg-[#314855]' }}"
                    >
                        {{ $label }}
                    </a>
                @endforeach
            </nav>
        </header>

        <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
            @if (session('status'))
                <div role="status" class="rounded-xl bg-[#E8F2E4] border-2 border-[#2F6B3C] px-4 py-3 text-sm font-semibold text-[#19452C]">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="rounded-xl bg-[#F9EBE7] border-2 border-[#9C381E] px-4 py-3 text-sm text-[#9C381E] space-y-1">
                    @foreach ($errors->all() as $error)
                        <p class="font-semibold">{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            @if ($golems->isEmpty() || $weapons->isEmpty())
                <div class="rounded-xl bg-[#FAF5E8] border-2 border-[#8C6211] p-5 flex flex-wrap items-center justify-between gap-4">
                    <div class="space-y-1">
                        <h2 class="font-display text-lg font-bold text-[#19452C]">Data Master Game Masih Kosong</h2>
                        <p class="text-sm text-[#5D462E]">
                            Tabel golem, senjata, atau unsur di database belum terisi. Muat data bawaan dari game REAKTORIA sekarang.
                        </p>
                    </div>
                    <form method="POST" action="{{ route('admin.seed') }}">
                        @csrf
                        <x-ui.button variant="forest" size="md" type="submit" class="min-h-11 cursor-pointer">
                            Muat Data Default Game
                        </x-ui.button>
                    </form>
                </div>
            @endif

            <!-- TAB 1: PLAYERS -->
            @if ($tab === 'players')
                <section class="space-y-5">
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <h1 class="font-display text-2xl sm:text-3xl font-extrabold uppercase text-[#19452C]">
                                Profil & Progres Player
                            </h1>
                            <p class="text-sm text-[#5D462E]">
                                Pantau profil alkemis, stage selesai, senjata yang diracik, riwayat battle, dan moderasi status akun.
                            </p>
                        </div>

                        <form method="GET" action="{{ route('admin.dashboard') }}" class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                            <input type="hidden" name="tab" value="players" />
                            <input
                                type="text"
                                name="q"
                                value="{{ $search }}"
                                placeholder="Cari nama atau gelar..."
                                aria-label="Cari nama atau gelar player"
                                class="min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] text-sm text-[#19452C] focus:outline-none focus:border-[#19452C]"
                            />
                            <select
                                name="status"
                                aria-label="Filter status player"
                                class="min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] text-sm text-[#19452C] focus:outline-none focus:border-[#19452C]"
                            >
                                <option value="all" @selected($statusFilter === 'all')>Semua Status</option>
                                <option value="active" @selected($statusFilter === 'active')>Aktif</option>
                                <option value="banned" @selected($statusFilter === 'banned')>Banned</option>
                            </select>
                            <x-ui.button variant="forest" size="md" type="submit" class="min-h-11 cursor-pointer">
                                Filter
                            </x-ui.button>
                        </form>
                    </div>

                    @if ($players->isEmpty())
                        <div class="rounded-xl bg-[#FAF5E8] border-2 border-[#D5C6AA] p-8 text-center space-y-2">
                            <h2 class="font-display text-lg font-bold text-[#19452C]">Belum Ada Player Terdaftar</h2>
                            <p class="text-sm text-[#5D462E] max-w-lg mx-auto">
                                Data player akan muncul otomatis saat pemain membuat profil di game Godot dan terhubung ke endpoint <code class="font-mono text-xs bg-white px-1.5 py-0.5 rounded border border-[#D5C6AA]">POST /api/v1/players</code>.
                            </p>
                        </div>
                    @else
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                            <!-- Player List -->
                            <div class="lg:col-span-5 space-y-2.5">
                                @foreach ($players as $player)
                                    @php
                                        $isSelected = $selectedPlayer && $selectedPlayer->id === $player->id;
                                    @endphp
                                    <a
                                        href="{{ route('admin.dashboard', ['tab' => 'players', 'player' => $player->id, 'q' => $search, 'status' => $statusFilter]) }}"
                                        class="block rounded-xl p-4 border-2 transition-colors focus:outline-none focus:ring-2 focus:ring-[#19452C] {{ $isSelected ? 'bg-white border-[#19452C] shadow-sm' : 'bg-[#FAF5E8] border-[#D5C6AA] hover:bg-white' }}"
                                    >
                                        <div class="flex items-start justify-between gap-2">
                                            <div>
                                                <div class="font-display font-bold text-base text-[#19452C]">
                                                    {{ $player->display_name }}
                                                </div>
                                                <div class="text-xs font-mono text-[#5D462E]">
                                                    {{ $player->title }} • Emblem: {{ $player->emblem_id }}
                                                </div>
                                            </div>
                                            <x-ui.badge :variant="$player->isBanned() ? 'roof' : 'grass'" size="sm">
                                                {{ strtoupper($player->status) }}
                                            </x-ui.badge>
                                        </div>
                                        <div class="mt-2.5 flex flex-wrap gap-3 text-xs font-mono text-[#5D462E]">
                                            <span>Stage Cleared: {{ $player->cleared_stages_count }}</span>
                                            <span>Runs: {{ $player->battle_runs_count }}</span>
                                            <span>Aktif: {{ $player->last_seen_at?->diffForHumans() ?? 'Baru' }}</span>
                                        </div>
                                    </a>
                                @endforeach
                            </div>

                            <!-- Selected Player Detail -->
                            @if ($selectedPlayer && $selectedPlayerDetail)
                                <div class="lg:col-span-7 rounded-xl bg-[#FAF5E8] border-2 border-[#D5C6AA] p-5 sm:p-6 space-y-6">
                                    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-[#D5C6AA] pb-4">
                                        <div>
                                            <span class="font-mono text-xs font-bold uppercase text-[#5D462E]">
                                                ID: {{ $selectedPlayer->id }}
                                            </span>
                                            <h2 class="font-display text-2xl font-extrabold text-[#19452C] mt-1">
                                                {{ $selectedPlayer->display_name }}
                                            </h2>
                                            <p class="text-sm text-[#5D462E]">
                                                {{ $selectedPlayer->title }} • Emblem <span class="font-mono font-bold">{{ $selectedPlayer->emblem_id }}</span>
                                            </p>
                                        </div>
                                        <x-ui.badge :variant="$selectedPlayer->isBanned() ? 'roof' : 'forest'">
                                            Status: {{ strtoupper($selectedPlayer->status) }}
                                        </x-ui.badge>
                                    </div>

                                    @if ($selectedPlayer->ban_reason)
                                        <div class="rounded-lg bg-[#F9EBE7] border border-[#E2BFB7] px-3.5 py-2.5 text-xs text-[#9C381E] font-semibold">
                                            Alasan Ban: {{ $selectedPlayer->ban_reason }}
                                        </div>
                                    @endif

                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                        <div class="rounded-lg bg-white border border-[#D5C6AA] p-3">
                                            <div class="font-mono text-[11px] uppercase text-[#5D462E]">Highest Stage</div>
                                            <div class="font-display text-xl font-bold text-[#19452C] mt-0.5">
                                                Stage {{ ($selectedPlayer->campaignProgress?->highest_unlocked_stage ?? 0) + 1 }}
                                            </div>
                                        </div>
                                        <div class="rounded-lg bg-white border border-[#D5C6AA] p-3">
                                            <div class="font-mono text-[11px] uppercase text-[#5D462E]">Loadout Aktif</div>
                                            <div class="font-mono text-xs font-bold text-[#185E73] mt-1">
                                                Slot 1: {{ $selectedPlayer->loadout?->slot_0_weapon_id ?? 'h2o_sword' }}<br />
                                                Slot 2: {{ $selectedPlayer->loadout?->slot_1_weapon_id ?: 'Kosong' }}
                                            </div>
                                        </div>
                                        <div class="rounded-lg bg-white border border-[#D5C6AA] p-3">
                                            <div class="font-mono text-[11px] uppercase text-[#5D462E]">Achievements</div>
                                            <div class="font-display text-xl font-bold text-[#8C6211] mt-0.5">
                                                {{ $selectedPlayerDetail['achievements_count'] }} Terbuka
                                            </div>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <div class="rounded-lg bg-white border border-[#D5C6AA] p-3.5 space-y-2">
                                            <h3 class="font-mono text-xs font-bold uppercase text-[#5D462E]">Unsur Terbuka</h3>
                                            <div class="flex flex-wrap gap-1.5">
                                                @forelse ($selectedPlayerDetail['unlocked_elements'] as $sym)
                                                    <x-ui.badge variant="chemistry" size="sm">{{ $sym }}</x-ui.badge>
                                                @empty
                                                    <span class="text-xs text-[#5D462E]">Belum ada unsur tercatat.</span>
                                                @endforelse
                                            </div>
                                        </div>

                                        <div class="rounded-lg bg-white border border-[#D5C6AA] p-3.5 space-y-2">
                                            <h3 class="font-mono text-xs font-bold uppercase text-[#5D462E]">Senjata Pernah Diracik</h3>
                                            <div class="flex flex-wrap gap-1.5">
                                                @forelse ($selectedPlayerDetail['crafted_weapons'] as $wid)
                                                    <x-ui.badge variant="gold" size="sm">{{ $wid }}</x-ui.badge>
                                                @empty
                                                    <span class="text-xs text-[#5D462E]">Belum ada senjata tercatat.</span>
                                                @endforelse
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Stage Best Times -->
                                    <div class="space-y-2">
                                        <h3 class="font-mono text-xs font-bold uppercase text-[#5D462E]">Progres & Rekor Stage</h3>
                                        @if ($selectedPlayer->stageProgress->isEmpty())
                                            <p class="text-xs text-[#5D462E] bg-white border border-[#D5C6AA] rounded-lg p-3">
                                                Belum ada stage yang diselesaikan oleh player ini.
                                            </p>
                                        @else
                                            <div class="overflow-x-auto rounded-lg border border-[#D5C6AA] bg-white">
                                                <table class="w-full text-left text-xs">
                                                    <thead class="bg-[#F4EBD9] font-mono uppercase text-[#5D462E]">
                                                        <tr>
                                                            <th class="px-3 py-2">Stage</th>
                                                            <th class="px-3 py-2">Status</th>
                                                            <th class="px-3 py-2">Best Time</th>
                                                            <th class="px-3 py-2">Clear</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody class="divide-y divide-[#E8DCC4]">
                                                        @foreach ($selectedPlayer->stageProgress as $sp)
                                                            <tr>
                                                                <td class="px-3 py-2 font-mono font-bold">{{ $sp->stage_id }}</td>
                                                                <td class="px-3 py-2">{{ $sp->is_cleared ? 'Cleared' : 'Progress' }}</td>
                                                                <td class="px-3 py-2 font-mono">{{ $sp->best_time_sec ? number_format($sp->best_time_sec, 2) . 's' : '-' }}</td>
                                                                <td class="px-3 py-2 font-mono">{{ $sp->clear_count }}x</td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        @endif
                                    </div>

                                    <!-- Recent Battle Runs -->
                                    <div class="space-y-2">
                                        <h3 class="font-mono text-xs font-bold uppercase text-[#5D462E]">Riwayat Battle Terbaru</h3>
                                        @if ($selectedPlayerDetail['recent_runs']->isEmpty())
                                            <p class="text-xs text-[#5D462E] bg-white border border-[#D5C6AA] rounded-lg p-3">
                                                Belum ada riwayat pertarungan.
                                            </p>
                                        @else
                                            <div class="overflow-x-auto rounded-lg border border-[#D5C6AA] bg-white">
                                                <table class="w-full text-left text-xs">
                                                    <thead class="bg-[#F4EBD9] font-mono uppercase text-[#5D462E]">
                                                        <tr>
                                                            <th class="px-3 py-2">Mode / Stage</th>
                                                            <th class="px-3 py-2">Hasil</th>
                                                            <th class="px-3 py-2">Durasi</th>
                                                            <th class="px-3 py-2">Senjata</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody class="divide-y divide-[#E8DCC4]">
                                                        @foreach ($selectedPlayerDetail['recent_runs'] as $run)
                                                            <tr>
                                                                <td class="px-3 py-2 font-mono">{{ $run->mode }} {{ $run->stage_id ? "({$run->stage_id})" : '' }}</td>
                                                                <td class="px-3 py-2 font-semibold uppercase">{{ $run->result }}</td>
                                                                <td class="px-3 py-2 font-mono">{{ number_format($run->duration_sec, 1) }}s</td>
                                                                <td class="px-3 py-2 font-mono">{{ $run->slot_0_weapon_id ?: '-' }}</td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        @endif
                                    </div>

                                    <!-- Moderation Controls -->
                                    <div class="pt-4 border-t border-[#D5C6AA] flex flex-wrap items-end justify-between gap-4">
                                        <form method="POST" action="{{ route('admin.players.status', $selectedPlayer) }}" class="flex flex-wrap items-end gap-2">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="{{ $selectedPlayer->isBanned() ? 'active' : 'banned' }}" />
                                            @if (! $selectedPlayer->isBanned())
                                                <div>
                                                    <label for="ban_reason" class="block text-[11px] font-mono uppercase text-[#5D462E] mb-1">
                                                        Alasan Ban (Opsional)
                                                    </label>
                                                    <input
                                                        id="ban_reason"
                                                        type="text"
                                                        name="ban_reason"
                                                        placeholder="Contoh: Waktu leaderboard tidak wajar"
                                                        class="min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] text-xs text-[#19452C]"
                                                    />
                                                </div>
                                            @endif
                                            <x-ui.button :variant="$selectedPlayer->isBanned() ? 'forest' : 'roof'" size="md" type="submit" class="min-h-11 cursor-pointer">
                                                {{ $selectedPlayer->isBanned() ? 'Aktifkan Kembali' : 'Ban Player' }}
                                            </x-ui.button>
                                        </form>

                                        <form method="POST" action="{{ route('admin.players.reset', $selectedPlayer) }}" onsubmit="return confirm('Reset progres campaign player ini?')">
                                            @csrf
                                            <x-ui.button variant="cream" size="md" type="submit" class="min-h-11 cursor-pointer">
                                                Reset Progres Campaign
                                            </x-ui.button>
                                        </form>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif
                </section>
            @endif

            <!-- TAB 2: GOLEMS & STAGES -->
            @if ($tab === 'golems')
                <section class="space-y-6">
                    <div>
                        <h1 class="font-display text-2xl sm:text-3xl font-extrabold uppercase text-[#19452C]">
                            Balancing Golem & Stage Campaign
                        </h1>
                        <p class="text-sm text-[#5D462E]">
                            Atur HP, damage serangan normal/spesial, range detection, kecepatan gerak, dan koordinat spawn golem. Setelah menyimpan, buka tab Publish untuk menerbitkan ke game.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                        @foreach ($golems as $golem)
                            <form method="POST" action="{{ route('admin.golems.update', $golem) }}" class="rounded-xl bg-[#FAF5E8] border-2 border-[#D5C6AA] p-5 space-y-4">
                                @csrf
                                @method('PATCH')

                                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#D5C6AA] pb-3">
                                    <div class="flex items-center gap-2.5">
                                        <span class="w-4 h-4 rounded-sm border border-[#2E1B0E]" style="background-color: {{ $golem->element_color_hex }};"></span>
                                        <div>
                                            <h2 class="font-display text-lg font-bold text-[#19452C]">{{ $golem->id }}</h2>
                                            <span class="font-mono text-xs text-[#5D462E]">Element: {{ $golem->element_name }}</span>
                                        </div>
                                    </div>
                                    <x-ui.button variant="forest" size="sm" type="submit" class="min-h-11 cursor-pointer">
                                        Simpan Golem
                                    </x-ui.button>
                                </div>

                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                                    <div class="col-span-2 sm:col-span-3">
                                        <label class="block font-mono font-bold uppercase text-[#5D462E] mb-1">Title</label>
                                        <input type="text" name="title" value="{{ $golem->title }}" required class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] text-sm" />
                                    </div>

                                    <div>
                                        <label class="block font-mono font-bold uppercase text-[#5D462E] mb-1">Max HP</label>
                                        <input type="number" step="0.1" name="max_health" value="{{ $golem->max_health }}" required class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] font-mono text-sm" />
                                    </div>
                                    <div>
                                        <label class="block font-mono font-bold uppercase text-[#B84E1F] mb-1">Attack Damage</label>
                                        <input type="number" step="0.1" name="attack_damage" value="{{ $golem->attack_damage }}" required class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] font-mono text-sm" />
                                    </div>
                                    <div>
                                        <label class="block font-mono font-bold uppercase text-[#B84E1F] mb-1">Special Damage</label>
                                        <input type="number" step="0.1" name="special_attack_damage" value="{{ $golem->special_attack_damage }}" required class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] font-mono text-sm" />
                                    </div>

                                    <div>
                                        <label class="block font-mono font-bold uppercase text-[#185E73] mb-1">Detection Range</label>
                                        <input type="number" step="0.1" name="detection_range" value="{{ $golem->detection_range }}" required class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] font-mono text-sm" />
                                    </div>
                                    <div>
                                        <label class="block font-mono font-bold uppercase text-[#5D462E] mb-1">Attack Range</label>
                                        <input type="number" step="0.1" name="attack_range" value="{{ $golem->attack_range }}" required class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] font-mono text-sm" />
                                    </div>
                                    <div>
                                        <label class="block font-mono font-bold uppercase text-[#5D462E] mb-1">Patrol Range</label>
                                        <input type="number" step="0.1" name="patrol_range" value="{{ $golem->patrol_range }}" required class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] font-mono text-sm" />
                                    </div>

                                    <div>
                                        <label class="block font-mono font-bold uppercase text-[#5D462E] mb-1">Attack Cooldown</label>
                                        <input type="number" step="0.1" name="attack_cooldown" value="{{ $golem->attack_cooldown }}" required class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] font-mono text-sm" />
                                    </div>
                                    <div>
                                        <label class="block font-mono font-bold uppercase text-[#5D462E] mb-1">Special Cooldown</label>
                                        <input type="number" step="0.1" name="special_attack_cooldown" value="{{ $golem->special_attack_cooldown }}" required class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] font-mono text-sm" />
                                    </div>
                                    <div>
                                        <label class="block font-mono font-bold uppercase text-[#5D462E] mb-1">Special Range</label>
                                        <input type="number" step="0.1" name="special_attack_range" value="{{ $golem->special_attack_range }}" required class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] font-mono text-sm" />
                                    </div>

                                    <div>
                                        <label class="block font-mono font-bold uppercase text-[#5D462E] mb-1">Walk Speed</label>
                                        <input type="number" step="0.1" name="walk_speed" value="{{ $golem->walk_speed }}" required class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] font-mono text-sm" />
                                    </div>
                                    <div>
                                        <label class="block font-mono font-bold uppercase text-[#5D462E] mb-1">Chase Speed</label>
                                        <input type="number" step="0.1" name="chase_speed" value="{{ $golem->chase_speed }}" required class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] font-mono text-sm" />
                                    </div>
                                    <div>
                                        <label class="block font-mono font-bold uppercase text-[#5D462E] mb-1">Rotation Speed</label>
                                        <input type="number" step="0.1" name="rotation_speed" value="{{ $golem->rotation_speed }}" required class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] font-mono text-sm" />
                                    </div>

                                    <div>
                                        <label class="block font-mono font-bold uppercase text-[#5D462E] mb-1">Spawn X</label>
                                        <input type="number" step="0.1" name="spawn_x" value="{{ $golem->spawn_x }}" required class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] font-mono text-sm" />
                                    </div>
                                    <div>
                                        <label class="block font-mono font-bold uppercase text-[#5D462E] mb-1">Spawn Y</label>
                                        <input type="number" step="0.1" name="spawn_y" value="{{ $golem->spawn_y }}" required class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] font-mono text-sm" />
                                    </div>
                                    <div>
                                        <label class="block font-mono font-bold uppercase text-[#5D462E] mb-1">Spawn Z</label>
                                        <input type="number" step="0.1" name="spawn_z" value="{{ $golem->spawn_z }}" required class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] font-mono text-sm" />
                                    </div>
                                </div>
                            </form>
                        @endforeach
                    </div>

                    <!-- Stage Multipliers -->
                    <div class="space-y-3 pt-4">
                        <h2 class="font-display text-xl font-bold uppercase text-[#19452C]">Skala Kesulitan Stage Campaign</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            @foreach ($stages as $stage)
                                <form method="POST" action="{{ route('admin.stages.update', $stage) }}" class="rounded-xl bg-[#FAF5E8] border-2 border-[#D5C6AA] p-4 space-y-3">
                                    @csrf
                                    @method('PATCH')
                                    <div>
                                        <span class="font-mono text-xs font-bold text-[#8C6211]">Stage {{ $stage->stage_number }} ({{ $stage->id }})</span>
                                        <h3 class="font-display text-base font-bold text-[#19452C]">{{ $stage->title }}</h3>
                                    </div>
                                    <div class="grid grid-cols-2 gap-2 text-xs">
                                        <div>
                                            <label class="block font-mono font-bold uppercase text-[#5D462E] mb-1">HP Scale</label>
                                            <input type="number" step="0.05" name="hp_scale" value="{{ $stage->hp_scale }}" required class="w-full min-h-11 px-2.5 py-1.5 rounded-lg bg-white border border-[#D5C6AA] font-mono text-sm" />
                                        </div>
                                        <div>
                                            <label class="block font-mono font-bold uppercase text-[#5D462E] mb-1">Damage Scale</label>
                                            <input type="number" step="0.05" name="damage_scale" value="{{ $stage->damage_scale }}" required class="w-full min-h-11 px-2.5 py-1.5 rounded-lg bg-white border border-[#D5C6AA] font-mono text-sm" />
                                        </div>
                                        <div class="col-span-2">
                                            <label class="block font-mono font-bold uppercase text-[#5D462E] mb-1">Ringkasan Musuh</label>
                                            <input type="text" name="enemy_summary" value="{{ $stage->enemy_summary }}" required class="w-full min-h-11 px-2.5 py-1.5 rounded-lg bg-white border border-[#D5C6AA] text-xs" />
                                        </div>
                                    </div>
                                    <x-ui.button variant="chemistry" size="sm" type="submit" class="w-full min-h-11 cursor-pointer">
                                        Simpan Stage
                                    </x-ui.button>
                                </form>
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif

            <!-- TAB 3: WEAPONS & PLAYER BASE STATS -->
            @if ($tab === 'weapons')
                <section class="space-y-6">
                    <div>
                        <h1 class="font-display text-2xl sm:text-3xl font-extrabold uppercase text-[#19452C]">
                            Damage Senjata Craft & Stat Dasar Player
                        </h1>
                        <p class="text-sm text-[#5D462E]">
                            Damage dasar senjata di game dihitung dari <code class="font-mono text-xs bg-white px-1.5 py-0.5 rounded border border-[#D5C6AA]">base_attack_power × base_damage_mult</code>, ditambah damage status (DPS) dan reaksi kimia.
                        </p>
                    </div>

                    <!-- Player Base Stats Form -->
                    <form method="POST" action="{{ route('admin.player-stats.update') }}" class="rounded-xl bg-[#FAF5E8] border-2 border-[#D5C6AA] p-5 space-y-4">
                        @csrf
                        @method('PATCH')
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#D5C6AA] pb-3">
                            <div>
                                <h2 class="font-display text-lg font-bold text-[#19452C]">Player Base Stats</h2>
                                <p class="text-xs text-[#5D462E]">Berlaku global untuk karakter pemain di semua stage.</p>
                            </div>
                            <x-ui.button variant="forest" size="md" type="submit" class="min-h-11 cursor-pointer">
                                Simpan Stat Player
                            </x-ui.button>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 text-xs">
                            <div>
                                <label class="block font-mono font-bold uppercase text-[#B84E1F] mb-1">Base Attack Power</label>
                                <input type="number" step="0.5" name="base_attack_power" value="{{ $baseStats->base_attack_power }}" required class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] font-mono text-sm" />
                            </div>
                            <div>
                                <label class="block font-mono font-bold uppercase text-[#5D462E] mb-1">Max Health</label>
                                <input type="number" step="1" name="max_health" value="{{ $baseStats->max_health }}" required class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] font-mono text-sm" />
                            </div>
                            <div>
                                <label class="block font-mono font-bold uppercase text-[#5D462E] mb-1">Attack Reach</label>
                                <input type="number" step="0.1" name="attack_reach" value="{{ $baseStats->attack_reach }}" required class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] font-mono text-sm" />
                            </div>
                            <div>
                                <label class="block font-mono font-bold uppercase text-[#5D462E] mb-1">Walk Speed</label>
                                <input type="number" step="0.1" name="walk_speed" value="{{ $baseStats->walk_speed }}" required class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] font-mono text-sm" />
                            </div>
                            <div>
                                <label class="block font-mono font-bold uppercase text-[#5D462E] mb-1">Sprint Speed</label>
                                <input type="number" step="0.1" name="sprint_speed" value="{{ $baseStats->sprint_speed }}" required class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] font-mono text-sm" />
                            </div>
                            <div>
                                <label class="block font-mono font-bold uppercase text-[#5D462E] mb-1">Jump Velocity</label>
                                <input type="number" step="0.1" name="jump_velocity" value="{{ $baseStats->jump_velocity }}" required class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] font-mono text-sm" />
                            </div>
                            <div>
                                <label class="block font-mono font-bold uppercase text-[#5D462E] mb-1">Dodge Speed</label>
                                <input type="number" step="0.1" name="dodge_speed" value="{{ $baseStats->dodge_speed }}" required class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] font-mono text-sm" />
                            </div>
                            <div>
                                <label class="block font-mono font-bold uppercase text-[#5D462E] mb-1">Dodge Duration</label>
                                <input type="number" step="0.05" name="dodge_duration" value="{{ $baseStats->dodge_duration }}" required class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] font-mono text-sm" />
                            </div>
                            <div>
                                <label class="block font-mono font-bold uppercase text-[#5D462E] mb-1">Dodge Cooldown</label>
                                <input type="number" step="0.05" name="dodge_cooldown" value="{{ $baseStats->dodge_cooldown }}" required class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] font-mono text-sm" />
                            </div>
                            <div>
                                <label class="block font-mono font-bold uppercase text-[#5D462E] mb-1">Gun Max Ammo</label>
                                <input type="number" step="1" name="gun_max_ammo" value="{{ $baseStats->gun_max_ammo }}" required class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] font-mono text-sm" />
                            </div>
                        </div>
                    </form>

                    <!-- Crafted Weapons Grid -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        @foreach ($weapons as $weapon)
                            <form method="POST" action="{{ route('admin.weapons.update', $weapon) }}" class="rounded-xl bg-[#FAF5E8] border-2 border-[#D5C6AA] p-5 space-y-4">
                                @csrf
                                @method('PATCH')

                                <div class="flex flex-wrap items-start justify-between gap-2 border-b border-[#D5C6AA] pb-3">
                                    <div>
                                        <span class="font-mono text-xs font-bold uppercase text-[#185E73]">
                                            {{ $weapon->id }} • {{ strtoupper($weapon->weapon_type) }} • {{ $weapon->formula }}
                                        </span>
                                        <h2 class="font-display text-lg font-bold text-[#19452C]">{{ $weapon->name }}</h2>
                                        <p class="text-xs text-[#5D462E] mt-0.5">
                                            Estimasi Base Hit: <strong class="font-mono text-[#B84E1F]">{{ number_format($baseStats->base_attack_power * $weapon->base_damage_mult, 1) }}</strong>
                                            ({{ $weapon->chem_class }})
                                        </p>
                                    </div>
                                    <x-ui.button variant="chemistry" size="sm" type="submit" class="min-h-11 cursor-pointer">
                                        Simpan
                                    </x-ui.button>
                                </div>

                                <div class="grid grid-cols-2 gap-3 text-xs">
                                    <div class="col-span-2">
                                        <label class="block font-mono font-bold uppercase text-[#5D462E] mb-1">Nama Senjata</label>
                                        <input type="text" name="name" value="{{ $weapon->name }}" required class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] text-sm" />
                                    </div>
                                    <div>
                                        <label class="block font-mono font-bold uppercase text-[#B84E1F] mb-1">Damage Multiplier</label>
                                        <input type="number" step="0.05" name="base_damage_mult" value="{{ $weapon->base_damage_mult }}" required class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] font-mono text-sm" />
                                    </div>
                                    <div>
                                        <label class="block font-mono font-bold uppercase text-[#5D462E] mb-1">Status Effect</label>
                                        <select name="status_effect_id" class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] font-mono text-sm">
                                            <option value="">Tidak Ada</option>
                                            @foreach ($statusEffects as $effect)
                                                <option value="{{ $effect->id }}" @selected($weapon->status_effect_id === $effect->id)>
                                                    {{ $effect->id }} ({{ $effect->label }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block font-mono font-bold uppercase text-[#5D462E] mb-1">Status DPS</label>
                                        <input type="number" step="0.5" name="status_dps" value="{{ $weapon->status_dps }}" required class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] font-mono text-sm" />
                                    </div>
                                    <div>
                                        <label class="block font-mono font-bold uppercase text-[#5D462E] mb-1">Status Duration (s)</label>
                                        <input type="number" step="0.5" name="status_duration" value="{{ $weapon->status_duration }}" required class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] font-mono text-sm" />
                                    </div>
                                </div>
                            </form>
                        @endforeach
                    </div>
                </section>
            @endif

            <!-- TAB 4: PUBLISH & SECURITY -->
            @if ($tab === 'publish')
                <section class="space-y-6">
                    <div>
                        <h1 class="font-display text-2xl sm:text-3xl font-extrabold uppercase text-[#19452C]">
                            Publish Config & Keamanan Admin
                        </h1>
                        <p class="text-sm text-[#5D462E]">
                            Terbitkan perubahan balancing agar game Godot langsung mengambil angka terbaru lewat <code class="font-mono text-xs bg-white px-1.5 py-0.5 rounded border border-[#D5C6AA]">/api/v1/bootstrap</code>, dan kelola kode akses Admin Panel.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <!-- Publish Config -->
                        <form method="POST" action="{{ route('admin.publish') }}" class="rounded-xl bg-[#FAF5E8] border-2 border-[#2F6B3C] p-5 space-y-4">
                            @csrf
                            <div>
                                <span class="font-mono text-xs font-bold uppercase text-[#2F6B3C]">Live-Ops Snapshot</span>
                                <h2 class="font-display text-xl font-bold text-[#19452C]">Publish Config ke Game</h2>
                                <p class="text-xs text-[#5D462E] mt-1">
                                    Versi aktif saat ini: <strong class="font-mono">v{{ $summary['latest_config_version'] }}</strong>.
                                </p>
                            </div>
                            <div>
                                <label for="changelog" class="block font-mono text-xs font-bold uppercase text-[#5D462E] mb-1.5">
                                    Catatan Perubahan (Changelog)
                                </label>
                                <input
                                    id="changelog"
                                    type="text"
                                    name="changelog"
                                    placeholder="Contoh: Nerf damage GolemLava, buff Crystal Bow"
                                    class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] text-sm"
                                />
                            </div>
                            <x-ui.button variant="forest" size="lg" type="submit" class="w-full min-h-11 cursor-pointer">
                                Publish Config Sekarang
                            </x-ui.button>
                        </form>

                        <!-- Change Access Code -->
                        <form method="POST" action="{{ route('admin.access-code.update') }}" class="rounded-xl bg-[#FAF5E8] border-2 border-[#D5C6AA] p-5 space-y-4">
                            @csrf
                            @method('PATCH')
                            <div>
                                <span class="font-mono text-xs font-bold uppercase text-[#8C6211]">Keamanan Akses</span>
                                <h2 class="font-display text-xl font-bold text-[#19452C]">Ubah Kata Sandi / Kode Akses</h2>
                                <p class="text-xs text-[#5D462E] mt-1">
                                    Kode akses disimpan sebagai hash di database (minimal 4 karakter).
                                </p>
                            </div>
                            <div class="space-y-3 text-xs">
                                <div>
                                    <label for="current_code" class="block font-mono font-bold uppercase text-[#5D462E] mb-1">Kode Akses Saat Ini</label>
                                    <input id="current_code" type="password" name="current_code" required class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] font-mono text-sm" />
                                </div>
                                <div>
                                    <label for="new_code" class="block font-mono font-bold uppercase text-[#5D462E] mb-1">Kode Akses Baru</label>
                                    <input id="new_code" type="password" name="new_code" minlength="4" required class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] font-mono text-sm" />
                                </div>
                                <div>
                                    <label for="new_code_confirmation" class="block font-mono font-bold uppercase text-[#5D462E] mb-1">Konfirmasi Kode Baru</label>
                                    <input id="new_code_confirmation" type="password" name="new_code_confirmation" minlength="4" required class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] font-mono text-sm" />
                                </div>
                            </div>
                            <x-ui.button variant="gold" size="md" type="submit" class="w-full min-h-11 cursor-pointer">
                                Simpan Kode Akses Baru
                            </x-ui.button>
                        </form>
                    </div>

                    <!-- App Settings -->
                    <form method="POST" action="{{ route('admin.settings.update') }}" class="rounded-xl bg-[#FAF5E8] border-2 border-[#D5C6AA] p-5 space-y-4">
                        @csrf
                        @method('PATCH')
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#D5C6AA] pb-3">
                            <div>
                                <h2 class="font-display text-lg font-bold text-[#19452C]">Pengaturan Aplikasi Game</h2>
                                <p class="text-xs text-[#5D462E]">Dikirim ke Godot saat boot melalui field <code class="font-mono">app</code>.</p>
                            </div>
                            <x-ui.button variant="chemistry" size="md" type="submit" class="min-h-11 cursor-pointer">
                                Simpan Pengaturan
                            </x-ui.button>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                            <label class="flex items-center gap-2.5 min-h-11 cursor-pointer">
                                <input
                                    type="checkbox"
                                    name="maintenance_mode"
                                    value="1"
                                    @checked($appSettings->maintenance_mode)
                                    class="w-5 h-5 rounded border-[#D5C6AA] text-[#19452C]"
                                />
                                <span class="font-mono font-bold uppercase text-[#9C381E]">Aktifkan Mode Maintenance</span>
                            </label>

                            <div>
                                <label for="min_client_version" class="block font-mono font-bold uppercase text-[#5D462E] mb-1">Min Client Version</label>
                                <input id="min_client_version" type="text" name="min_client_version" value="{{ $appSettings->min_client_version }}" required class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] font-mono text-sm" />
                            </div>

                            <div>
                                <label for="maintenance_message" class="block font-mono font-bold uppercase text-[#5D462E] mb-1">Pesan Maintenance</label>
                                <input id="maintenance_message" type="text" name="maintenance_message" value="{{ $appSettings->maintenance_message }}" class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] text-sm" />
                            </div>

                            <div>
                                <label for="announcement_text" class="block font-mono font-bold uppercase text-[#5D462E] mb-1">Pengumuman Dalam Game</label>
                                <input id="announcement_text" type="text" name="announcement_text" value="{{ $appSettings->announcement_text }}" class="w-full min-h-11 px-3 py-2 rounded-lg bg-white border border-[#D5C6AA] text-sm" />
                            </div>
                        </div>
                    </form>

                    <!-- Release History -->
                    <div class="rounded-xl bg-[#FAF5E8] border-2 border-[#D5C6AA] p-5 space-y-3">
                        <h2 class="font-display text-lg font-bold text-[#19452C]">Riwayat Publish Config</h2>
                        @if ($releases->isEmpty())
                            <p class="text-xs text-[#5D462E]">
                                Belum ada release yang dipublish. Saat belum ada release, endpoint <code class="font-mono">/api/v1/bootstrap</code> mengirim konfigurasi aktif langsung dengan <code class="font-mono">config_version = 0</code>.
                            </p>
                        @else
                            <div class="overflow-x-auto rounded-lg border border-[#D5C6AA] bg-white">
                                <table class="w-full text-left text-xs">
                                    <thead class="bg-[#F4EBD9] font-mono uppercase text-[#5D462E]">
                                        <tr>
                                            <th class="px-3 py-2">Versi</th>
                                            <th class="px-3 py-2">Changelog</th>
                                            <th class="px-3 py-2">Manifest Hash</th>
                                            <th class="px-3 py-2">Waktu Publish</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-[#E8DCC4]">
                                        @foreach ($releases as $rel)
                                            <tr>
                                                <td class="px-3 py-2 font-mono font-bold text-[#19452C]">v{{ $rel->version }}</td>
                                                <td class="px-3 py-2">{{ $rel->changelog }}</td>
                                                <td class="px-3 py-2 font-mono text-[11px]">{{ substr($rel->manifest_hash, 0, 16) }}...</td>
                                                <td class="px-3 py-2 font-mono">{{ $rel->published_at?->format('Y-m-d H:i') }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </section>
            @endif
        </main>
    </div>
</x-layouts.app>
