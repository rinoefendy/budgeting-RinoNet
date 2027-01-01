{{-- Contextual Sub-Tabs for Dasbor (Ringkasan & Perbandingan) --}}
<nav aria-label="Sub-menu Dasbor" class="border-b border-[#7DA0CA]/35 mb-5 overflow-x-auto">
    <div class="flex items-center gap-1 min-w-max">
        <a href="{{ route('admin.dashboard') }}"
           aria-current="{{ request()->routeIs('admin.dashboard') ? 'page' : 'false' }}"
           class="rn-tab inline-flex items-center px-4 min-h-[44px] text-sm font-bold transition-colors {{ request()->routeIs('admin.dashboard') ? 'text-[#052659] dark:text-[#C1E8FF]' : 'text-slate-600 dark:text-slate-300 hover:text-[#052659] dark:hover:text-white' }}"
           @if(request()->routeIs('admin.dashboard')) aria-selected="true" @endif>
            Ringkasan Bulanan
        </a>
        <a href="{{ route('admin.comparison.index') }}"
           aria-current="{{ request()->routeIs('admin.comparison.*') ? 'page' : 'false' }}"
           class="rn-tab inline-flex items-center px-4 min-h-[44px] text-sm font-bold transition-colors {{ request()->routeIs('admin.comparison.*') ? 'text-[#052659] dark:text-[#C1E8FF]' : 'text-slate-600 dark:text-slate-300 hover:text-[#052659] dark:hover:text-white' }}"
           @if(request()->routeIs('admin.comparison.*')) aria-selected="true" @endif>
            Perbandingan Lintas Bulan
        </a>
    </div>
</nav>
