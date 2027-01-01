@extends('_admin.budgeting.layout')

@php
    use App\Usecase\Budgeting\BudgetingHelper;
    $direction = $data['direction'];
    $selectedDate = $data['selected_date'];
    $netFlow = $data['total_in'] - $data['total_out'];

    $shortRp = function (int $v): string {
        $abs = abs($v);
        if ($abs >= 1_000_000) return round($v / 1_000_000, 1) . 'jt';
        if ($abs >= 1_000) return round($v / 1_000) . 'rb';
        return (string) $v;
    };
@endphp

@section('content')
    @include('_admin.budgeting._tabs_history')

    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div>
            <h1 class="rn-page-title font-extrabold tracking-tight text-[#052659] dark:text-white">Timeline & Kalender Mutasi</h1>
            <p class="text-xs sm:text-sm text-[#5483B3] dark:text-[#C1E8FF]/80 mt-0.5">
                Gabungan pemasukan kas harian dan pengeluaran bulan {{ $month }} dikelompokkan per tanggal.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="openGlobalCashDialog()" class="btn-rn-glass min-h-[44px] px-3.5 rounded-xl text-xs font-bold">+ Kas</button>
            <button type="button" onclick="openGlobalExpenseDialog()" class="btn-rn-primary min-h-[44px] px-3.5 rounded-xl text-xs font-bold">+ Pengeluaran</button>
        </div>
    </div>

    {{-- FOTO-2 COMPACT 3-COLUMN SUMMARY STRIP (Neraca | Pendapatan | Belanja) --}}
    <div class="rn-card rounded-2xl grid grid-cols-3 divide-x divide-slate-200 dark:divide-white/10 mb-5 overflow-hidden">
        <div class="p-3 sm:p-4 text-center sm:text-left">
            <div class="text-[11px] font-bold text-slate-500 dark:text-[#7DA0CA]">Neraca</div>
            <div class="text-sm sm:text-lg font-extrabold num mt-0.5 {{ $netFlow >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400' }}">
                {{ BudgetingHelper::formatRupiah($netFlow) }}
            </div>
        </div>
        <div class="p-3 sm:p-4 text-center sm:text-left">
            <div class="text-[11px] font-bold text-slate-500 dark:text-[#7DA0CA]">Pendapatan</div>
            <div class="text-sm sm:text-lg font-extrabold num text-emerald-700 dark:text-emerald-400 mt-0.5">
                {{ BudgetingHelper::formatRupiah($data['total_in']) }}
            </div>
        </div>
        <div class="p-3 sm:p-4 text-center sm:text-left">
            <div class="text-[11px] font-bold text-slate-500 dark:text-[#7DA0CA]">Belanja</div>
            <div class="text-sm sm:text-lg font-extrabold num text-rose-700 dark:text-rose-400 mt-0.5">
                {{ BudgetingHelper::formatRupiah($data['total_out']) }}
            </div>
        </div>
    </div>

    {{-- Filter Bar --}}
    <search class="block mb-5">
        <form method="GET" action="{{ route('admin.history.index') }}" class="rn-card rounded-2xl p-3.5 flex flex-wrap items-end gap-3">
            <input type="hidden" name="month" value="{{ $month }}">
            @if ($selectedDate)
                <input type="hidden" name="date" value="{{ $selectedDate }}">
            @endif

            {{-- Direction Filter Pills --}}
            <div>
                <div class="text-xs font-semibold text-slate-500 dark:text-[#7DA0CA] mb-1">Arus</div>
                <div class="inline-flex rounded-xl border border-[#7DA0CA]/40 overflow-hidden bg-white dark:bg-[#021024]">
                    @foreach (['all' => 'Semua', 'in' => 'Masuk', 'out' => 'Keluar'] as $dKey => $dLabel)
                        <a href="{{ request()->fullUrlWithQuery(['direction' => $dKey]) }}"
                           class="min-h-[40px] px-3 inline-flex items-center text-xs font-bold transition-colors {{ $direction === $dKey ? 'bg-[#052659] text-white dark:bg-[#5483B3] dark:text-[#021024]' : 'text-slate-600 dark:text-[#C1E8FF] hover:bg-[#EBF4FC] dark:hover:bg-white/10' }}">
                            {{ $dLabel }}
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="flex-1 min-w-[160px]">
                <label for="hist-cat" class="block text-xs font-semibold text-slate-500 dark:text-[#7DA0CA] mb-1">Kategori Pengeluaran</label>
                <select id="hist-cat" name="category_id" onchange="this.form.submit()" class="w-full rounded-xl px-3 py-2 !min-h-[42px] bg-white dark:bg-[#021024] text-sm">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected($data['category_id'] === $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex-1 min-w-[180px]">
                <label for="hist-q" class="block text-xs font-semibold text-slate-500 dark:text-[#7DA0CA] mb-1">Cari Keterangan</label>
                <input id="hist-q" type="search" name="q" value="{{ $data['search'] }}" placeholder="Cari nama transaksi..." class="w-full rounded-xl px-3 py-2 !min-h-[42px] bg-white dark:bg-[#021024] text-sm">
            </div>

            <div class="flex gap-2">
                <button type="submit" class="btn-rn-primary min-h-[42px] px-4 rounded-xl text-xs font-bold">Cari</button>
                @if ($selectedDate || $direction !== 'all' || $data['category_id'] || $data['search'])
                    <a href="{{ route('admin.history.index', ['month' => $month]) }}" class="btn-rn-glass min-h-[42px] px-3 inline-flex items-center rounded-xl text-xs font-bold">Reset</a>
                @endif
            </div>
        </form>
    </search>

    {{-- 2-COLUMN WORKBENCH: LEFT CALENDAR + RIGHT DATE-GROUPED TIMELINE --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
        {{-- LEFT (5 cols): Monthly Interactive Calendar --}}
        <section aria-labelledby="calendar-heading" class="xl:col-span-5 xl:sticky xl:top-24 rn-card rounded-2xl p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2 mb-3">
                <div>
                    <h2 id="calendar-heading" class="text-sm font-extrabold text-[#052659] dark:text-white">Kalender Mutasi ({{ $month }})</h2>
                    <p class="text-xs text-slate-500 dark:text-[#7DA0CA]">Ketuk tanggal untuk menyaring timeline.</p>
                </div>
                @if ($selectedDate)
                    <a href="{{ request()->fullUrlWithQuery(['date' => null]) }}" class="text-xs font-bold text-[#5483B3] dark:text-[#C1E8FF] hover:underline">Tampilkan Semua Tanggal</a>
                @endif
            </div>

            {{-- Weekday headers --}}
            <div class="grid grid-cols-7 gap-1 text-center text-[11px] font-bold text-[#5483B3] dark:text-[#7DA0CA] mb-1.5">
                @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $wd)
                    <div class="py-1">{{ $wd }}</div>
                @endforeach
            </div>

            {{-- Calendar Grid --}}
            <div class="grid grid-cols-7 gap-1">
                @for ($pad = 1; $pad < $data['first_weekday_iso']; $pad++)
                    <div class="min-h-[48px] sm:min-h-[68px] rounded-lg bg-slate-50/50 dark:bg-white/[0.02]"></div>
                @endfor

                @foreach ($data['calendar_days'] as $cd)
                    @php
                        $isSelected = $selectedDate === $cd['date'];
                        $targetDate = $isSelected ? null : $cd['date'];
                        $hasActivity = $cd['in'] > 0 || $cd['out'] > 0;
                    @endphp
                    <a href="{{ request()->fullUrlWithQuery(['date' => $targetDate]) }}"
                       aria-current="{{ $isSelected ? 'date' : 'false' }}"
                       class="min-h-[48px] sm:min-h-[68px] p-1 sm:p-1.5 rounded-xl border flex flex-col justify-between transition-colors {{ $isSelected ? 'bg-[#052659] text-white border-[#052659] dark:bg-[#5483B3] dark:text-[#021024]' : ($hasActivity ? 'bg-white dark:bg-[#021024]/60 border-[#7DA0CA]/35 hover:border-[#052659]' : 'bg-slate-50/70 dark:bg-white/[0.03] border-transparent hover:border-[#7DA0CA]/40') }}">
                        <div class="text-xs font-extrabold num leading-none {{ $isSelected ? 'text-white dark:text-[#021024]' : 'text-[#052659] dark:text-slate-200' }}">
                            {{ $cd['day'] }}
                        </div>

                        {{-- Mobile dots (< 640px) to prevent cramped numbers --}}
                        <div class="flex sm:hidden items-center justify-center gap-1 mt-1">
                            @if ($cd['in'] > 0)
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            @endif
                            @if ($cd['out'] > 0)
                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                            @endif
                        </div>

                        {{-- Desktop/Tablet compact numbers (>= 640px) --}}
                        <div class="hidden sm:block text-[10px] num leading-tight space-y-0.5 mt-1">
                            @if ($cd['in'] > 0)
                                <div class="font-bold truncate {{ $isSelected ? 'text-[#C1E8FF] dark:text-[#021024]' : 'text-emerald-700 dark:text-emerald-400' }}">+{{ $shortRp($cd['in']) }}</div>
                            @endif
                            @if ($cd['out'] > 0)
                                <div class="font-bold truncate {{ $isSelected ? 'text-rose-200 dark:text-rose-950' : 'text-rose-700 dark:text-rose-400' }}">-{{ $shortRp($cd['out']) }}</div>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="mt-3 pt-3 border-t border-slate-100 dark:border-white/10 flex items-center gap-4 text-[11px] text-slate-500 dark:text-[#7DA0CA]">
                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-emerald-500"></span> Kas Masuk</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-rose-500"></span> Pengeluaran</span>
            </div>

            {{-- FOTO-2 COMPACT CATEGORY BREAKDOWN LIST (Nama Kategori | Nominal | %) --}}
            @if ($data['category_breakdown']->isNotEmpty())
                <div class="mt-4 pt-4 border-t border-slate-200 dark:border-white/10">
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#052659] dark:text-[#C1E8FF]">Ringkasan Kategori</h3>
                        <span class="text-[11px] text-slate-500 dark:text-[#7DA0CA]">Ketuk untuk saring</span>
                    </div>
                    <div class="rounded-xl overflow-hidden border border-[#7DA0CA]/30 divide-y divide-slate-100 dark:divide-white/10">
                        @foreach ($data['category_breakdown'] as $idx => $cb)
                            <a href="{{ request()->fullUrlWithQuery(['category_id' => $data['category_id'] === $cb['category_id'] ? null : $cb['category_id']]) }}"
                               class="px-3 py-2 flex items-center justify-between gap-2 text-xs transition-colors {{ $idx % 2 === 1 ? 'bg-[#EBF4FC]/60 dark:bg-white/[0.04]' : 'bg-white dark:bg-transparent' }} {{ $data['category_id'] === $cb['category_id'] ? 'ring-1 ring-inset ring-[#052659] font-extrabold' : 'hover:bg-[#C1E8FF]/30 dark:hover:bg-white/10' }}">
                                <span class="font-bold text-[#052659] dark:text-slate-100 truncate">{{ $cb['name'] }}</span>
                                <span class="num font-bold text-rose-700 dark:text-rose-400 whitespace-nowrap">
                                    {{ BudgetingHelper::formatRupiah($cb['total'], false) }} <span class="text-slate-400 mx-0.5">|</span> {{ number_format($cb['percent'], 2) }}%
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>

        {{-- RIGHT (7 cols): Date-Grouped Chronological Timeline --}}
        <section aria-labelledby="timeline-heading" class="xl:col-span-7 space-y-4">
            <h2 id="timeline-heading" class="sr-only">Daftar Transaksi Dikelompokkan per Tanggal</h2>

            @forelse ($data['groups'] as $grp)
                <article class="rn-card rounded-2xl overflow-hidden">
                    {{-- Date Group Header with Daily Subtotals --}}
                    <div class="px-4 py-3 bg-[#EBF4FC]/80 dark:bg-[#052659]/80 border-b border-[#7DA0CA]/30 flex flex-wrap items-center justify-between gap-2">
                        <div class="text-sm font-extrabold text-[#052659] dark:text-white">{{ $grp['label'] }}</div>
                        <div class="flex flex-wrap items-center gap-2 text-xs num">
                            @if ($grp['in'] > 0)
                                <span class="font-bold text-emerald-700 dark:text-emerald-400">+{{ BudgetingHelper::formatRupiah($grp['in'], false) }}</span>
                            @endif
                            @if ($grp['out'] > 0)
                                <span class="font-bold text-rose-700 dark:text-rose-400">-{{ BudgetingHelper::formatRupiah($grp['out'], false) }}</span>
                            @endif
                            <span class="px-2 py-0.5 rounded-md font-extrabold {{ $grp['net'] >= 0 ? 'bg-white/90 text-[#052659] dark:bg-[#021024]/70 dark:text-[#C1E8FF]' : 'bg-rose-100 text-rose-800 dark:bg-rose-950/70 dark:text-rose-300' }}">
                                Net {{ BudgetingHelper::formatRupiah($grp['net'], false) }}
                            </span>
                        </div>
                    </div>

                    {{-- Transactions in this Date (Full-row semantic <button> opens Edit/Delete modal) --}}
                    <div class="divide-y divide-slate-100 dark:divide-white/10">
                        @foreach ($grp['items'] as $item)
                            <button type="button"
                                    onclick='{{ $item->record_type === "cash" ? "openGlobalCashDialog" : "openGlobalExpenseDialog" }}(@json($item->record))'
                                    class="w-full text-left px-4 py-3 flex items-center justify-between gap-3 hover:bg-[#EBF4FC]/60 active:bg-[#C1E8FF]/40 dark:hover:bg-white/10 transition-colors group">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 font-extrabold text-sm {{ $item->direction === 'in' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/70 dark:text-emerald-300' : 'bg-rose-100 text-rose-700 dark:bg-rose-950/70 dark:text-rose-300' }}" aria-hidden="true">
                                        {{ $item->direction === 'in' ? '+' : '-' }}
                                    </span>
                                    <div class="min-w-0">
                                        <div class="text-sm font-bold text-[#052659] dark:text-white truncate group-hover:text-[#5483B3] dark:group-hover:text-[#C1E8FF]">{{ $item->title }}</div>
                                        <div class="flex flex-wrap items-center gap-1.5 mt-0.5 text-xs">
                                            <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-white/10 text-slate-700 dark:text-[#C1E8FF] font-semibold">{{ $item->category }}</span>
                                            <span class="text-slate-500 dark:text-[#7DA0CA] truncate">{{ $item->subtitle }}</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    <div class="text-right num font-extrabold text-sm {{ $item->direction === 'in' ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400' }}">
                                        {{ $item->direction === 'in' ? '+' : '-' }}{{ BudgetingHelper::formatRupiah($item->amount) }}
                                    </div>
                                    <svg class="w-4 h-4 text-slate-400 group-hover:text-[#052659] dark:group-hover:text-[#C1E8FF] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                </div>
                            </button>
                        @endforeach
                    </div>
                </article>
            @empty
                <div class="rn-card rounded-2xl p-10 text-center">
                    <p class="text-sm text-slate-600 dark:text-[#C1E8FF]/80 mb-4">
                        Tidak ada catatan transaksi pada filter {{ $selectedDate ?: $month }}.
                    </p>
                    <div class="flex justify-center gap-2">
                        <button type="button" onclick="openGlobalCashDialog()" class="btn-rn-glass min-h-[44px] px-4 rounded-xl text-xs font-bold">+ Catat Kas</button>
                        <button type="button" onclick="openGlobalExpenseDialog()" class="btn-rn-primary min-h-[44px] px-4 rounded-xl text-xs font-bold">+ Catat Pengeluaran</button>
                    </div>
                </div>
            @endforelse
        </section>
    </div>
@endsection
