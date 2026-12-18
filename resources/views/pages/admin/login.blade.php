<x-layouts.app title="Admin Panel Access • Reaktoria">
    <main class="flex-1 flex items-center justify-center px-4 py-12 bg-[#EDF6EB]">
        <div class="w-full max-w-md rounded-xl bg-[#FAF5E8] border-2 border-[#D5C6AA] p-6 sm:p-8 shadow-md space-y-6">
            <div class="space-y-2 border-b border-[#D5C6AA] pb-4">
                <div class="flex items-center justify-between gap-3">
                    <span class="font-mono text-xs font-bold uppercase tracking-wider text-[#5D462E]">
                        Reaktoria Control Gate
                    </span>
                    <a href="{{ url('/') }}" class="text-xs font-semibold text-[#185E73] hover:underline">
                        Kembali ke Beranda
                    </a>
                </div>
                <h1 class="font-display text-2xl sm:text-3xl font-extrabold uppercase text-[#19452C]">
                    Admin Panel
                </h1>
                <p class="text-sm text-[#4A3B2A]">
                    Masukkan kode akses untuk mengelola profil player, stat golem, dan balancing senjata.
                </p>
            </div>

            <form method="POST" action="{{ route('admin.unlock') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="access_code" class="block text-xs font-mono font-bold uppercase tracking-wider text-[#5D462E] mb-2">
                        Kode Akses
                    </label>
                    <input
                        id="access_code"
                        name="access_code"
                        type="password"
                        inputmode="numeric"
                        autofocus
                        required
                        class="w-full min-h-11 px-3.5 py-2.5 rounded-lg bg-white border-2 border-[#D5C6AA] text-[#19452C] font-mono text-base tracking-widest focus:outline-none focus:border-[#19452C]"
                    />
                    @error('access_code')
                        <p class="mt-2 text-xs font-semibold text-[#9C381E]">{{ $message }}</p>
                    @enderror
                </div>

                <x-ui.button variant="forest" size="lg" type="submit" class="w-full min-h-11 cursor-pointer">
                    Buka Admin Panel
                </x-ui.button>
            </form>
        </div>
    </main>
</x-layouts.app>
