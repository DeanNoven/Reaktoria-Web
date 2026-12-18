<header
    x-data="{
        mobileOpen: false,
        adminGateOpen: false,
        adminUnlocked: {{ session('reactoria_admin_authenticated') === true ? 'true' : 'false' }},
        accessCode: '',
        adminError: '',
        adminLoading: false,
        openAdminPanel() {
            if (this.adminUnlocked) {
                window.location.href = '{{ route('admin.dashboard') }}';
                return;
            }
            this.adminError = '';
            this.accessCode = '';
            this.adminGateOpen = true;
            this.mobileOpen = false;
            this.$nextTick(() => this.$refs.adminCodeInput?.focus());
        },
        async submitAdminCode() {
            if (!this.accessCode.trim() || this.adminLoading) return;
            this.adminLoading = true;
            this.adminError = '';
            try {
                const res = await fetch('{{ route('admin.unlock') }}', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ access_code: this.accessCode })
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    this.adminError = data.message || 'Kode akses tidak sesuai.';
                    this.$nextTick(() => this.$refs.adminCodeInput?.focus());
                    return;
                }
                window.location.href = data.redirect || '{{ route('admin.dashboard') }}';
            } catch (e) {
                this.adminError = 'Gagal terhubung ke server. Silakan coba lagi.';
            } finally {
                this.adminLoading = false;
            }
        }
    }"
    @keydown.escape.window="adminGateOpen = false"
    class="w-full relative z-40 bg-reaktoria-hud/80 backdrop-blur-md border-b border-reaktoria-hud-border/60 shadow-[0_4px_16px_rgba(0,0,0,0.2)]"
>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-18 flex items-center justify-between">
        
        <!-- Left: Reaktoria Logo -->
        <div class="flex items-center gap-3">
            <x-ui.logo size="md" />
        </div>

        <!-- Center / Desktop Navigation Links -->
        <nav class="hidden md:flex items-center gap-1 lg:gap-2">
            <a href="#world" class="px-3 py-1.5 text-sm font-medium font-display tracking-wide text-reaktoria-cream-dim hover:text-white hover:bg-white/5 rounded transition-colors">
                World
            </a>
            <a href="#chemistry" class="px-3 py-1.5 text-sm font-medium font-display tracking-wide text-reaktoria-cream-dim hover:text-white hover:bg-white/5 rounded transition-colors">
                Chemistry
            </a>
            <a href="#adventure" class="px-3 py-1.5 text-sm font-medium font-display tracking-wide text-reaktoria-cream-dim hover:text-white hover:bg-white/5 rounded transition-colors">
                Adventure
            </a>
            <a href="#gameplay" class="px-3 py-1.5 text-sm font-medium font-display tracking-wide text-reaktoria-cream-dim hover:text-white hover:bg-white/5 rounded transition-colors">
                Gameplay
            </a>
            <a href="#game-modes" class="px-3 py-1.5 text-sm font-medium font-display tracking-wide text-reaktoria-cream-dim hover:text-white hover:bg-white/5 rounded transition-colors">
                Modes
            </a>
            <a href="#archive" class="px-3 py-1.5 text-sm font-medium font-display tracking-wide text-reaktoria-cream-dim hover:text-white hover:bg-white/5 rounded transition-colors">
                Archive
            </a>
        </nav>

        <!-- Right: Action Buttons -->
        <div class="hidden sm:flex items-center gap-2.5">
            <x-ui.button variant="menu" size="sm" href="#enter-game" @click="$dispatch('open-game-modal')" class="px-4 py-2 text-xs font-display tracking-widest uppercase border-reaktoria-cream/90 shadow-md">
                <svg class="w-3.5 h-3.5 text-reaktoria-cream-light" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14.5 17.5L3 6V3h3l11.5 11.5" />
                    <path d="M13 19l6-6" />
                    <path d="M16 16l4 4" />
                    <path d="M19 21l2-2" />
                </svg>
                <span>Enter Game</span>
            </x-ui.button>

            <x-ui.button variant="gold" size="sm" type="button" @click="openAdminPanel()" class="px-3.5 py-2 text-xs font-display tracking-wider uppercase cursor-pointer">
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                    <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                </svg>
                <span>Admin Panel</span>
            </x-ui.button>
        </div>

        <!-- Mobile Menu Toggle Button -->
        <div class="flex md:hidden items-center gap-2">
            <x-ui.button variant="menu" size="sm" href="#enter-game" @click="$dispatch('open-game-modal')" class="sm:hidden text-xs px-2.5 py-1.5">
                Play
            </x-ui.button>
            <button 
                @click="mobileOpen = !mobileOpen" 
                type="button" 
                class="p-2 min-w-11 min-h-11 inline-flex items-center justify-center rounded text-reaktoria-cream hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-reaktoria-cream/50"
                aria-label="Toggle navigation menu"
            >
                <svg x-show="!mobileOpen" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
                <svg x-show="mobileOpen" x-cloak class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

    </div>

    <!-- Mobile Navigation Drawer -->
    <div 
        x-show="mobileOpen" 
        x-cloak 
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 -translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 -translate-y-2"
        class="md:hidden border-t border-reaktoria-hud-border/80 bg-reaktoria-hud/95 px-4 pt-3 pb-5 space-y-2 backdrop-blur-lg shadow-xl"
    >
        <a href="#world" @click="mobileOpen = false" class="block px-3 py-2 text-base font-display text-reaktoria-cream hover:bg-white/10 rounded">World</a>
        <a href="#chemistry" @click="mobileOpen = false" class="block px-3 py-2 text-base font-display text-reaktoria-cream hover:bg-white/10 rounded">Chemistry</a>
        <a href="#adventure" @click="mobileOpen = false" class="block px-3 py-2 text-base font-display text-reaktoria-cream hover:bg-white/10 rounded">Adventure</a>
        <a href="#gameplay" @click="mobileOpen = false" class="block px-3 py-2 text-base font-display text-reaktoria-cream hover:bg-white/10 rounded">Gameplay</a>
        <a href="#game-modes" @click="mobileOpen = false" class="block px-3 py-2 text-base font-display text-reaktoria-cream hover:bg-white/10 rounded">Modes</a>
        <a href="#archive" @click="mobileOpen = false" class="block px-3 py-2 text-base font-display text-reaktoria-cream hover:bg-white/10 rounded">Archive</a>
        
        <div class="pt-2 space-y-2">
            <x-ui.button variant="menu" size="md" href="#enter-game" @click="$dispatch('open-game-modal'); mobileOpen = false" class="w-full justify-center min-h-11">
                <svg class="w-4 h-4 text-reaktoria-cream-light" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14.5 17.5L3 6V3h3l11.5 11.5" />
                    <path d="M13 19l6-6" />
                    <path d="M16 16l4 4" />
                    <path d="M19 21l2-2" />
                </svg>
                <span>Enter Game</span>
            </x-ui.button>

            <x-ui.button variant="gold" size="md" type="button" @click="openAdminPanel()" class="w-full justify-center min-h-11 cursor-pointer">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                    <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                </svg>
                <span>Admin Panel</span>
            </x-ui.button>
        </div>
    </div>

    <!-- Admin Panel Access Code Modal -->
    <div
        x-cloak
        x-show="adminGateOpen"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75 backdrop-blur-sm"
        role="dialog"
        aria-modal="true"
        aria-labelledby="admin-gate-title"
    >
        <div class="fixed inset-0" @click="adminGateOpen = false" aria-hidden="true"></div>

        <div
            class="relative z-10 w-full max-w-md rounded-xl bg-[#FAF5E8] border-2 border-[#D5C6AA] p-6 sm:p-7 text-[#2E1B0E] shadow-xl"
            @click.stop
        >
            <div class="flex items-start justify-between gap-4 border-b border-[#D5C6AA] pb-4">
                <div>
                    <p class="font-mono text-[11px] font-bold uppercase tracking-widest text-[#5D462E]">
                        Reaktoria Control Gate
                    </p>
                    <h2 id="admin-gate-title" class="font-display text-2xl font-extrabold uppercase text-[#19452C] mt-1">
                        Akses Admin Panel
                    </h2>
                </div>
                <button
                    type="button"
                    @click="adminGateOpen = false"
                    class="min-w-11 min-h-11 inline-flex items-center justify-center rounded-lg text-[#5D462E] hover:bg-[#EFE5CD] focus:outline-none focus:ring-2 focus:ring-[#19452C]"
                    aria-label="Tutup dialog akses admin"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form @submit.prevent="submitAdminCode()" class="mt-5 space-y-4">
                <div>
                    <label for="navbar-admin-code" class="block text-xs font-mono font-bold uppercase tracking-wider text-[#5D462E] mb-2">
                        Masukkan Kode Akses
                    </label>
                    <input
                        id="navbar-admin-code"
                        x-ref="adminCodeInput"
                        x-model="accessCode"
                        type="password"
                        inputmode="numeric"
                        autocomplete="current-password"
                        placeholder="Contoh: 0903"
                        required
                        class="w-full min-h-11 px-3.5 py-2.5 rounded-lg bg-white border-2 border-[#D5C6AA] text-[#19452C] font-mono text-base tracking-widest focus:outline-none focus:border-[#19452C]"
                    />
                </div>

                <p x-show="adminError" x-text="adminError" role="alert" class="text-xs font-semibold text-[#9C381E] bg-[#F9EBE7] border border-[#E2BFB7] rounded-lg px-3 py-2"></p>

                <div class="flex items-center justify-end gap-2.5 pt-2">
                    <x-ui.button variant="cream" size="md" type="button" @click="adminGateOpen = false" class="min-h-11 cursor-pointer">
                        Batal
                    </x-ui.button>
                    <x-ui.button variant="forest" size="md" type="submit" ::disabled="adminLoading" class="min-h-11 cursor-pointer">
                        <span x-show="!adminLoading">Masuk Panel</span>
                        <span x-show="adminLoading" x-cloak>Memeriksa...</span>
                    </x-ui.button>
                </div>
            </form>
        </div>
    </div>
</header>
