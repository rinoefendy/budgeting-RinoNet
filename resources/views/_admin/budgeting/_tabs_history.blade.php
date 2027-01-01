{{-- Contextual Sub-Tabs for Riwayat (Timeline & Kalender, Kas 6 Saluran, Pengeluaran) --}}
<nav aria-label="Sub-menu Riwayat" class="border-b border-[#7DA0CA]/35 mb-5 overflow-x-auto">
    <div class="flex items-center gap-1 min-w-max">
        <a href="{{ route('admin.history.index') }}"
           aria-current="{{ request()->routeIs('admin.history.*') ? 'page' : 'false' }}"
           class="rn-tab inline-flex items-center px-4 min-h-[44px] text-sm font-bold transition-colors {{ request()->routeIs('admin.history.*') ? 'text-[#052659] dark:text-[#C1E8FF]' : 'text-slate-600 dark:text-slate-300 hover:text-[#052659] dark:hover:text-white' }}"
           @if(request()->routeIs('admin.history.*')) aria-selected="true" @endif>
            Timeline & Kalender
        </a>
        <a href="{{ route('admin.cash.index') }}"
           aria-current="{{ request()->routeIs('admin.cash.*') ? 'page' : 'false' }}"
           class="rn-tab inline-flex items-center px-4 min-h-[44px] text-sm font-bold transition-colors {{ request()->routeIs('admin.cash.*') ? 'text-[#052659] dark:text-[#C1E8FF]' : 'text-slate-600 dark:text-slate-300 hover:text-[#052659] dark:hover:text-white' }}"
           @if(request()->routeIs('admin.cash.*')) aria-selected="true" @endif>
            Kas 6 Saluran
        </a>
        <a href="{{ route('admin.expenses.index') }}"
           aria-current="{{ request()->routeIs('admin.expenses.*') ? 'page' : 'false' }}"
           class="rn-tab inline-flex items-center px-4 min-h-[44px] text-sm font-bold transition-colors {{ request()->routeIs('admin.expenses.*') ? 'text-[#052659] dark:text-[#C1E8FF]' : 'text-slate-600 dark:text-slate-300 hover:text-[#052659] dark:hover:text-white' }}"
           @if(request()->routeIs('admin.expenses.*')) aria-selected="true" @endif>
            Pengeluaran
        </a>
    </div>
</nav>
