<nav class="bg-white border-b border-gray-100 sticky top-0 z-50 shadow-sm">
    <div class="max-w-7xl mx-auto px-4 py-3 flex flex-wrap md:flex-nowrap items-center justify-between gap-3 md:gap-4">
        <a href="/" class="flex items-center gap-2 shrink-0 order-1">
            <div class="w-9 h-9 bg-green-600 rounded-xl flex items-center justify-center shadow">
                <i class='bx bx-package text-white text-xl'></i>
            </div>
            <div class="leading-tight">
                <span class="block text-sm sm:text-base font-extrabold text-gray-900 leading-none">
                    {{ config('app.name', 'GrosirKita') }}
                </span>
                <span class="block text-[9px] sm:text-[10px] font-bold text-green-600 uppercase tracking-widest leading-none mt-0.5">
                    Beli Per Pack
                </span>
            </div>
        </a>

        <div class="flex items-center gap-1.5 sm:gap-2 shrink-0 order-2 md:order-3">
            @auth
                @if (auth()->user()->role === 'admin')
                    <a href="{{ route('dashboard.index') }}"
                       class="flex items-center gap-1.5 text-xs sm:text-sm font-semibold text-gray-700 border border-gray-300 hover:border-green-500 hover:text-green-600 px-3 sm:px-4 py-2 rounded-full transition">
                        <i class='bx bx-cog text-base'></i>
                        <span class="hidden sm:inline">Dashboard</span>
                    </a>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit"
                            class="flex items-center gap-1.5 text-xs sm:text-sm font-semibold text-white bg-orange-500 hover:bg-orange-600 px-3 sm:px-4 py-2 rounded-full transition">
                            <i class="bx bx-door-open text-base"></i>
                            <span class="hidden sm:inline">Logout</span>
                        </button>
                    </form>
                @else
                    <a href="{{ route('user.orders.index') }}"
                       class="flex items-center gap-1.5 text-xs sm:text-sm font-semibold text-gray-700 border border-gray-300 hover:border-green-500 hover:text-green-600 px-3 sm:px-3.5 py-2 rounded-full transition"
                       title="Riwayat & Status Pesanan">
                        <i class='bx bx-receipt text-base'></i>
                        <span class="hidden sm:inline">Pesanan</span>
                    </a>
                    <a href="{{ route('wishlist.index') }}" class="relative shrink-0 group mr-1" title="Daftar Keinginan">
                        <div class="w-9 h-9 sm:w-10 sm:h-10 flex items-center justify-center rounded-full hover:bg-gray-100 transition">
                            <i class='bx bx-heart text-gray-600 text-xl sm:text-2xl group-hover:text-green-600 transition'></i>
                        </div>
                        <span class="absolute -top-0.5 -right-0.5 w-4 h-4 sm:w-5 sm:h-5 bg-orange-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center">
                            {{ $wishlistCount ?? 0 }}
                        </span>
                    </a>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit"
                            class="flex items-center gap-1.5 text-xs sm:text-sm font-semibold text-white bg-orange-500 hover:bg-orange-600 px-3 sm:px-4 py-2 rounded-full transition">
                            <i class="bx bx-door-open text-base"></i>
                            <span class="hidden sm:inline">Logout</span>
                        </button>
                    </form>
                @endif
            @else
                <a href="{{ route('login') }}"
                   class="flex items-center gap-1.5 text-xs sm:text-sm font-semibold text-gray-700 border border-gray-300 hover:border-green-500 hover:text-green-600 px-3 sm:px-4 py-2 rounded-full transition">
                    <i class='bx bx-user text-base'></i>
                    <span>Masuk</span>
                </a>
                <a href="{{ route('register') }}"
                   class="text-xs sm:text-sm font-semibold text-white bg-orange-500 hover:bg-orange-600 px-3 sm:px-4 py-2 rounded-full transition shadow-sm">
                    Daftar
                </a>
            @endauth
        </div>

        <form action="{{ route('product-list') }}" method="GET"
              class="w-full md:flex-1 md:max-w-xl flex items-center gap-2 order-3 md:order-2">
            <div class="flex-1 flex items-center bg-gray-50 border border-gray-200 rounded-full px-3.5 sm:px-4 py-2 gap-2 focus-within:border-green-500 focus-within:ring-2 focus-within:ring-green-100 transition min-w-0">
                <i class='bx bx-search text-gray-400 text-lg shrink-0'></i>
                <input
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Cari nama barang grosir..."
                    class="w-full bg-transparent text-xs sm:text-sm text-gray-700 placeholder-gray-400 focus:outline-none min-w-0"
                >
            </div>
            <button type="submit"
                class="bg-green-600 hover:bg-green-700 text-white text-xs sm:text-sm font-semibold px-4 sm:px-5 py-2 sm:py-2.5 rounded-full transition shadow-sm shrink-0">
                Cari
            </button>
        </form>

    </div>
</nav>
