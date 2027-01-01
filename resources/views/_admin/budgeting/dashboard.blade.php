@extends('_admin.budgeting.layout')

@php
    use App\Usecase\Budgeting\BudgetingHelper;
    $month = $data['month'];
    $year = $data['year'];
    $cards = $data['monthly_cards'];
    $labaUsaha = $cards['laba_usaha'];
@endphp

@section('content')
    @include('_admin.budgeting._tabs_dashboard')

    <div class="mb-4">
        <h1 class="rn-page-title font-extrabold tracking-tight text-[#052659] dark:text-white">Ringkasan Keuangan {{ $month }}</h1>
        <p class="text-xs sm:text-sm text-[#5483B3] dark:text-[#C1E8FF]/80 mt-0.5">Perbandingan terhadap {{ $data['prev_month'] }} dan tren operasional tahun {{ $year }}.</p>
    </div>

    {{-- ROW 1: FOTO-3 COMPACT LEDGER + 3-COLUMN ACTION STRIPS (High-Density Mobile & Desktop Overview) --}}
    <section aria-labelledby="heading-overview" class="space-y-3 mb-5">
        <h2 id="heading-overview" class="sr-only">Ringkasan Cepat Keuangan</h2>

        {{-- 3-Column Quick Action Strip 1 --}}
        <div class="grid grid-cols-3 gap-2">
            <button type="button" onclick="openGlobalCashDialog()" class="btn-rn-glass min-h-[44px] px-2.5 rounded-xl text-xs sm:text-sm font-bold flex items-center justify-center gap-1.5">
                <span class="text-emerald-600 dark:text-emerald-400 font-extrabold">+</span>
                <span>Kas</span>
            </button>
            <button type="button" onclick="openGlobalExpenseDialog()" class="btn-rn-primary min-h-[44px] px-2.5 rounded-xl text-xs sm:text-sm font-bold flex items-center justify-center gap-1.5">
                <span>+</span>
                <span>Pengeluaran</span>
            </button>
            <a href="{{ route('admin.budgets.index', ['month' => $month]) }}" class="btn-rn-glass min-h-[44px] px-2.5 rounded-xl text-xs sm:text-sm font-bold flex items-center justify-center gap-1.5">
                <span>Anggaran</span>
            </a>
        </div>

        {{-- 3 Compact Key-Value Ledger Cards (Foto 3 pattern: Saldo, Pemasukan, Pengeluaran) --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
            {{-- Blok 1: Saldo & Profit --}}
            <div class="rn-card rounded-2xl overflow-hidden">
                <div class="px-4 py-2 bg-[#EBF4FC]/90 dark:bg-[#052659]/80 border-b border-[#7DA0CA]/30 flex items-center justify-between">
                    <span class="text-xs font-extrabold uppercase tracking-wider text-[#052659] dark:text-[#C1E8FF]">Saldo & Profit</span>
                    <span class="text-[11px] font-bold num {{ $labaUsaha['diff'] >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400' }}">
                        {{ $labaUsaha['diff'] >= 0 ? '+' : '' }}{{ $labaUsaha['percent'] !== null ? $labaUsaha['percent'].'%' : 'Baru' }} vs {{ $data['prev_month'] }}
                    </span>
                </div>
                <dl class="divide-y divide-slate-100 dark:divide-white/10 text-xs sm:text-sm">
                    <div class="px-4 py-2.5 flex justify-between gap-2">
                        <dt class="text-slate-600 dark:text-[#C1E8FF]/80 font-medium">Saldo 6 Saluran</dt>
                        <dd class="num font-extrabold text-[#052659] dark:text-white">{{ BudgetingHelper::formatRupiah($data['latest_cash_balance']) }}</dd>
                    </div>
                    <div class="px-4 py-2.5 flex justify-between gap-2">
                        <dt class="text-slate-600 dark:text-[#C1E8FF]/80 font-medium">Laba Bersih (Kas)</dt>
                        <dd class="num font-bold {{ $cards['laba']['current'] >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400' }}">{{ BudgetingHelper::formatRupiah($cards['laba']['current']) }}</dd>
                    </div>
                    <div class="px-4 py-2.5 flex justify-between gap-2 bg-[#EBF4FC]/50 dark:bg-white/5">
                        <dt class="text-[#052659] dark:text-[#C1E8FF] font-bold">Laba Usaha</dt>
                        <dd class="num font-extrabold text-emerald-700 dark:text-emerald-400">{{ BudgetingHelper::formatRupiah($labaUsaha['current']) }}</dd>
                    </div>
                    <div class="px-4 py-2.5 flex justify-between gap-2">
                        <dt class="text-slate-600 dark:text-[#C1E8FF]/80 font-medium">Penarikan Profit</dt>
                        <dd class="num font-bold text-[#5483B3] dark:text-[#C1E8FF]">{{ BudgetingHelper::formatRupiah($cards['profit_withdrawal']['current']) }}</dd>
                    </div>
                </dl>
            </div>

            {{-- Blok 2: Pemasukan --}}
            <div class="rn-card rounded-2xl overflow-hidden">
                <div class="px-4 py-2 bg-[#EBF4FC]/90 dark:bg-[#052659]/80 border-b border-[#7DA0CA]/30 flex items-center justify-between">
                    <span class="text-xs font-extrabold uppercase tracking-wider text-[#052659] dark:text-[#C1E8FF]">Pemasukan ({{ $month }})</span>
                    <span class="text-[11px] font-bold num {{ $cards['income']['diff'] >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400' }}">
                        {{ $cards['income']['diff'] >= 0 ? '+' : '' }}{{ $cards['income']['percent'] !== null ? $cards['income']['percent'].'%' : 'Baru' }}
                    </span>
                </div>
                <dl class="divide-y divide-slate-100 dark:divide-white/10 text-xs sm:text-sm">
                    @foreach ($data['checkpoints'] as $cp)
                        <div class="px-4 py-2.5 flex justify-between gap-2">
                            <dt class="text-slate-600 dark:text-[#C1E8FF]/80 font-medium">Periode {{ $cp['period_key'] }}</dt>
                            <dd class="num font-bold text-emerald-700 dark:text-emerald-400">{{ BudgetingHelper::formatRupiah($cp['income']) }}</dd>
                        </div>
                    @endforeach
                    <div class="px-4 py-2.5 flex justify-between gap-2 bg-[#EBF4FC]/50 dark:bg-white/5">
                        <dt class="text-[#052659] dark:text-[#C1E8FF] font-bold">Total Bulan Ini</dt>
                        <dd class="num font-extrabold text-emerald-700 dark:text-emerald-400">{{ BudgetingHelper::formatRupiah($cards['income']['current']) }}</dd>
                    </div>
                </dl>
            </div>

            {{-- Blok 3: Pengeluaran --}}
            <div class="rn-card rounded-2xl overflow-hidden">
                <div class="px-4 py-2 bg-[#EBF4FC]/90 dark:bg-[#052659]/80 border-b border-[#7DA0CA]/30 flex items-center justify-between">
                    <span class="text-xs font-extrabold uppercase tracking-wider text-[#052659] dark:text-[#C1E8FF]">Pengeluaran</span>
                    <span class="text-[11px] font-bold num {{ $cards['expense']['diff'] <= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400' }}">
                        {{ $cards['expense']['diff'] >= 0 ? '+' : '' }}{{ $cards['expense']['percent'] !== null ? $cards['expense']['percent'].'%' : 'Baru' }}
                    </span>
                </div>
                <dl class="divide-y divide-slate-100 dark:divide-white/10 text-xs sm:text-sm">
                    <div class="px-4 py-2.5 flex justify-between gap-2">
                        <dt class="text-slate-600 dark:text-[#C1E8FF]/80 font-medium">Hari Ini</dt>
                        <dd class="num font-bold text-rose-700 dark:text-rose-400">{{ BudgetingHelper::formatRupiah($data['today_expense']) }}</dd>
                    </div>
                    <div class="px-4 py-2.5 flex justify-between gap-2">
                        <dt class="text-slate-600 dark:text-[#C1E8FF]/80 font-medium">Periode {{ $data['current_period_key'] }}</dt>
                        <dd class="num font-bold text-rose-700 dark:text-rose-400">{{ BudgetingHelper::formatRupiah($data['current_period_expense']) }}</dd>
                    </div>
                    <div class="px-4 py-2.5 flex justify-between gap-2 bg-[#EBF4FC]/50 dark:bg-white/5">
                        <dt class="text-[#052659] dark:text-[#C1E8FF] font-bold">Bulan Ini ({{ $month }})</dt>
                        <dd class="num font-extrabold text-rose-700 dark:text-rose-400">{{ BudgetingHelper::formatRupiah($cards['expense']['current']) }}</dd>
                    </div>
                    <div class="px-4 py-2.5 flex justify-between gap-2">
                        <dt class="text-slate-600 dark:text-[#C1E8FF]/80 font-medium">Tahun Berjalan ({{ $year }})</dt>
                        <dd class="num font-bold text-rose-700 dark:text-rose-400">{{ BudgetingHelper::formatRupiah($data['year_expense']) }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        {{-- 3-Column Quick Navigation Strip 2 (Foto 3 bottom strip: Kalender, Perbandingan, Riwayat Kas) --}}
        <div class="grid grid-cols-3 gap-2">
            <a href="{{ route('admin.history.index', ['month' => $month]) }}" class="btn-rn-glass min-h-[42px] px-2.5 rounded-xl text-xs font-bold flex items-center justify-center text-center">
                Kalender & Riwayat
            </a>
            <a href="{{ route('admin.comparison.index') }}" class="btn-rn-glass min-h-[42px] px-2.5 rounded-xl text-xs font-bold flex items-center justify-center text-center">
                Perbandingan
            </a>
            <a href="{{ route('admin.cash.index', ['month' => $month]) }}" class="btn-rn-glass min-h-[42px] px-2.5 rounded-xl text-xs font-bold flex items-center justify-center text-center">
                Kas 6 Saluran
            </a>
        </div>
    </section>

    {{-- ROW 2: ASYMMETRIC EXECUTIVE GRID (Reference Image 1: Left 8 cols [Saldo + Donut / Annual Chart] + Right 4 cols Tall Horizontal Bars) --}}
    <section aria-labelledby="heading-analytics" class="grid grid-cols-1 xl:grid-cols-12 gap-5 mb-5">
        <h2 id="heading-analytics" class="sr-only">Analitik dan Anggaran</h2>

        {{-- LEFT 8 COLS --}}
        <div class="xl:col-span-8 flex flex-col gap-5 min-w-0">
            {{-- Top Sub-row: Saldo 6 Saluran Card + Donut Pengeluaran Usaha --}}
            <div class="grid grid-cols-1 md:grid-cols-12 gap-5">
                <div class="md:col-span-5 rn-card rounded-2xl p-5 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-sm font-extrabold text-[#052659] dark:text-white">Saldo 6 Saluran</h3>
                            <a href="{{ route('admin.cash.index', ['month' => $month]) }}" class="text-xs font-bold text-[#5483B3] dark:text-[#C1E8FF] hover:underline">Detail &#8594;</a>
                        </div>
                        <div class="w-11 h-11 rounded-xl bg-[#C1E8FF]/70 dark:bg-[#5483B3]/30 text-[#052659] dark:text-[#C1E8FF] flex items-center justify-center mt-4">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                        </div>
                        <div class="text-2xl font-extrabold num text-[#052659] dark:text-white mt-3">
                            {{ BudgetingHelper::formatRupiah($data['latest_cash_balance']) }}
                        </div>
                        <p class="text-xs text-slate-500 dark:text-[#7DA0CA] mt-1">Posisi terakhir bulan {{ $month }} (Tripay, BSI, BCA, Mandiri, BRI, E-Money).</p>
                    </div>
                    <div class="mt-4 pt-3 border-t border-slate-100 dark:border-white/10">
                        <button type="button" onclick="openGlobalCashDialog()" class="btn-rn-glass w-full min-h-[42px] rounded-xl text-xs font-bold">
                            + Perbarui Saldo Kas Hari Ini
                        </button>
                    </div>
                </div>

                <div class="md:col-span-7 rn-card rounded-2xl p-5 flex flex-col">
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <h3 class="text-sm font-extrabold text-[#052659] dark:text-white">Komposisi Pengeluaran Usaha</h3>
                        <span class="text-[11px] font-semibold text-[#5483B3] dark:text-[#C1E8FF]/80">Tanpa Penarikan Profit</span>
                    </div>
                    @if (count($data['charts']['category_donut']['labels']) === 0)
                        <div class="flex-1 min-h-[190px] flex items-center justify-center text-sm text-slate-500 border border-dashed border-[#7DA0CA]/40 rounded-xl">
                            Belum ada pengeluaran usaha di bulan {{ $month }}.
                        </div>
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-center flex-1">
                            <div class="h-44 relative">
                                <canvas id="chart-category-donut"></canvas>
                            </div>
                            <div class="space-y-2">
                                @foreach ($data['top_categories'] as $tc)
                                    <div class="flex items-center justify-between gap-2 text-xs">
                                        <span class="font-semibold text-slate-700 dark:text-slate-200 truncate">{{ $tc['name'] }}</span>
                                        <span class="num font-bold text-[#052659] dark:text-[#C1E8FF] shrink-0">{{ $tc['percent'] }}%</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Bottom Sub-row: Wide Annual Chart (Pemasukan vs Pengeluaran / Tren Laba Usaha) --}}
            <div class="rn-card rounded-2xl p-5 flex flex-col">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 dark:border-white/10 pb-3 mb-4">
                    <div>
                        <h3 class="text-sm font-extrabold text-[#052659] dark:text-white">Pemasukan vs Pengeluaran & Laba Usaha ({{ $year }})</h3>
                        <p class="text-xs text-slate-500 dark:text-[#7DA0CA]">Klik tab untuk beralih antara grafik batang arus kas dan garis laba usaha.</p>
                    </div>
                    <div role="tablist" aria-label="Pilih grafik tahunan" class="flex items-center gap-1">
                        <button type="button" role="tab" id="tab-annual-bar" aria-selected="true" onclick="switchAnnualTab('bar')" class="rn-tab px-3 py-2 text-xs font-bold text-slate-600 dark:text-[#C1E8FF]/80">
                            Arus Kas
                        </button>
                        <button type="button" role="tab" id="tab-annual-line" aria-selected="false" onclick="switchAnnualTab('line')" class="rn-tab px-3 py-2 text-xs font-bold text-slate-600 dark:text-[#C1E8FF]/80">
                            Laba Usaha
                        </button>
                    </div>
                </div>
                <div id="panel-annual-bar" role="tabpanel" aria-labelledby="tab-annual-bar" class="h-72 relative">
                    <canvas id="chart-income-expense"></canvas>
                </div>
                <div id="panel-annual-line" role="tabpanel" aria-labelledby="tab-annual-line" class="h-72 relative" hidden>
                    <canvas id="chart-laba-usaha"></canvas>
                </div>
            </div>
        </div>

        {{-- RIGHT 4 COLS TALL PANEL: Anggaran vs Realisasi Horizontal Bars (Reference Image 1 Right Column) --}}
        <div class="xl:col-span-4 rn-card rounded-2xl p-5 flex flex-col min-w-0">
            <div class="flex items-center justify-between gap-2 mb-1">
                <h3 class="text-sm font-extrabold text-[#052659] dark:text-white">Anggaran vs Realisasi</h3>
                <a href="{{ route('admin.budgets.index', ['month' => $month]) }}" class="text-xs font-bold text-[#5483B3] dark:text-[#C1E8FF] hover:underline">Workbench &#8594;</a>
            </div>
            <p class="text-xs text-slate-500 dark:text-[#7DA0CA] mb-4">Perbandingan anggaran 3 periode dan realisasi bulan {{ $month }}.</p>

            @if (count($data['charts']['budget_vs_actual']['labels']) === 0)
                <div class="flex-1 min-h-[260px] flex items-center justify-center text-sm text-slate-500 border border-dashed border-[#7DA0CA]/40 rounded-xl">
                    Belum ada data anggaran/realisasi untuk {{ $month }}.
                </div>
            @else
                <div class="flex-1 min-h-[420px] relative">
                    <canvas id="chart-budget-actual"></canvas>
                </div>
            @endif
        </div>
    </section>

    {{-- ROW 3: 3 CHECKPOINT PROFIT SCORECARDS --}}
    <section aria-labelledby="heading-checkpoint">
        <div class="flex flex-wrap items-baseline justify-between gap-2 mb-3">
            <h2 id="heading-checkpoint" class="text-sm font-extrabold text-[#052659] dark:text-white">Checkpoint Profit 3 Periode</h2>
            <span class="text-xs text-[#5483B3] dark:text-[#C1E8FF]/80">Target = Pemasukan {{ $data['prev_month'] }} dikurangi Total Anggaran Periode</span>
        </div>

        <div class="checkpoint-grid">
            @foreach ($data['checkpoints'] as $cp)
                <article class="checkpoint-card rn-card rounded-2xl p-5 border-t-4 {{ $cp['is_on_target'] ? 'border-t-emerald-600' : 'border-t-rose-600' }}">
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100 dark:border-white/10">
                        <h3 class="text-sm font-bold text-[#052659] dark:text-white">{{ $cp['label'] }}</h3>
                        <span class="px-2.5 py-0.5 rounded-md text-xs font-bold {{ $cp['is_on_target'] ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-300' : 'bg-rose-50 text-rose-800 dark:bg-rose-950/70 dark:text-rose-300' }}">
                            {{ $cp['is_on_target'] ? 'Tercapai' : 'Di Bawah Target' }}
                        </span>
                    </div>

                    <div class="py-3.5 grid grid-cols-2 gap-3">
                        <div>
                            <div class="text-xs text-slate-500 dark:text-[#7DA0CA]">Real Profit</div>
                            <div class="text-lg font-extrabold num mt-0.5 {{ $cp['is_on_target'] ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400' }}">
                                {{ BudgetingHelper::formatRupiah($cp['real_profit']) }}
                            </div>
                        </div>
                        <div>
                            <div class="text-xs text-slate-500 dark:text-[#7DA0CA]">Target Profit</div>
                            <div class="text-lg font-extrabold num text-[#052659] dark:text-[#C1E8FF] mt-0.5">
                                {{ BudgetingHelper::formatRupiah($cp['target_profit']) }}
                            </div>
                        </div>
                    </div>

                    <dl class="pt-3 border-t border-slate-100 dark:border-white/10 space-y-1.5 text-xs">
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500 dark:text-[#7DA0CA]">Pemasukan Bln Lalu</dt>
                            <dd class="num font-medium text-slate-700 dark:text-slate-200">{{ BudgetingHelper::formatRupiah($cp['prev_income']) }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500 dark:text-[#7DA0CA]">Pemasukan Periode Ini</dt>
                            <dd class="num font-bold text-[#052659] dark:text-white">{{ BudgetingHelper::formatRupiah($cp['income']) }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500 dark:text-[#7DA0CA]">Pengeluaran Periode Ini</dt>
                            <dd class="num font-medium text-slate-700 dark:text-slate-200">{{ BudgetingHelper::formatRupiah($cp['expense']) }}</dd>
                        </div>
                    </dl>
                </article>
            @endforeach
        </div>
    </section>
@endsection

@push('scripts')
<script>
    const chartData = @js($data['charts']);
    let chartInstances = [];

    function switchAnnualTab(which) {
        const isBar = which === 'bar';
        document.getElementById('tab-annual-bar').setAttribute('aria-selected', String(isBar));
        document.getElementById('tab-annual-line').setAttribute('aria-selected', String(!isBar));
        document.getElementById('panel-annual-bar').hidden = !isBar;
        document.getElementById('panel-annual-line').hidden = isBar;
    }

    async function renderDashboardCharts() {
        const Chart = await window.loadChartJs();
        chartInstances.forEach(c => c.destroy());
        chartInstances = [];

        const isDark = document.documentElement.classList.contains('dark');
        const textColor = isDark ? '#C1E8FF' : '#052659';
        const gridColor = isDark ? 'rgba(125, 160, 202, 0.14)' : 'rgba(84, 131, 179, 0.16)';

        const moneyTick = (v) => {
            const abs = Math.abs(v);
            if (abs >= 1_000_000) return (v / 1_000_000).toFixed(1).replace('.0', '') + ' jt';
            if (abs >= 1_000) return (v / 1_000).toFixed(0) + ' rb';
            return v;
        };

        const baseOpts = {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { labels: { color: textColor, boxWidth: 12 } },
                tooltip: {
                    callbacks: {
                        label: (ctx) => `${ctx.dataset.label || ctx.label}: ${window.formatRupiah(ctx.parsed.y ?? ctx.parsed.x ?? ctx.parsed)}`
                    }
                }
            },
            scales: {
                x: { ticks: { color: textColor }, grid: { display: false } },
                y: { ticks: { color: textColor, callback: moneyTick }, grid: { color: gridColor } }
            }
        };

        const el1 = document.getElementById('chart-income-expense');
        if (el1) {
            chartInstances.push(new Chart(el1, {
                type: 'bar',
                data: {
                    labels: chartData.month_labels,
                    datasets: [
                        { label: 'Pemasukan', data: chartData.income_vs_expense.income, backgroundColor: isDark ? '#7DA0CA' : '#052659', borderRadius: 6 },
                        { label: 'Pengeluaran', data: chartData.income_vs_expense.expense, backgroundColor: '#5483B3', borderRadius: 6 }
                    ]
                },
                options: baseOpts
            }));
        }

        const el2 = document.getElementById('chart-laba-usaha');
        if (el2) {
            chartInstances.push(new Chart(el2, {
                type: 'line',
                data: {
                    labels: chartData.month_labels,
                    datasets: [{
                        label: 'Laba Usaha',
                        data: chartData.laba_usaha,
                        borderColor: '#059669',
                        backgroundColor: 'rgba(5, 150, 105, 0.14)',
                        fill: true,
                        tension: 0.3,
                        pointRadius: 4
                    }]
                },
                options: baseOpts
            }));
        }

        const el3 = document.getElementById('chart-category-donut');
        if (el3 && chartData.category_donut.labels.length > 0) {
            const palette = ['#052659', '#5483B3', '#7DA0CA', '#C1E8FF', '#0f766e', '#0369a1', '#b45309', '#be123c'];
            chartInstances.push(new Chart(el3, {
                type: 'doughnut',
                data: {
                    labels: chartData.category_donut.labels,
                    datasets: [{
                        data: chartData.category_donut.values,
                        backgroundColor: chartData.category_donut.labels.map((_, i) => palette[i % palette.length]),
                        borderWidth: 2,
                        borderColor: isDark ? '#052659' : '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '58%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => `${ctx.label}: ${window.formatRupiah(ctx.parsed)}`
                            }
                        }
                    }
                }
            }));
        }

        const el4 = document.getElementById('chart-budget-actual');
        if (el4 && chartData.budget_vs_actual.labels.length > 0) {
            chartInstances.push(new Chart(el4, {
                type: 'bar',
                data: {
                    labels: chartData.budget_vs_actual.labels,
                    datasets: [
                        { label: 'Anggaran', data: chartData.budget_vs_actual.budget, backgroundColor: isDark ? 'rgba(193, 232, 255, 0.25)' : '#C1E8FF', borderRadius: 4 },
                        { label: 'Realisasi', data: chartData.budget_vs_actual.actual, backgroundColor: isDark ? '#7DA0CA' : '#5483B3', borderRadius: 4 }
                    ]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'top', labels: { color: textColor, boxWidth: 10, font: { size: 11 } } },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => `${ctx.dataset.label}: ${window.formatRupiah(ctx.parsed.x)}`
                            }
                        }
                    },
                    scales: {
                        x: { ticks: { color: textColor, callback: moneyTick, font: { size: 10 } }, grid: { color: gridColor } },
                        y: { ticks: { color: textColor, font: { size: 11 } }, grid: { display: false } }
                    }
                }
            }));
        }
    }

    document.addEventListener('DOMContentLoaded', renderDashboardCharts);
    window.addEventListener('rinonet-theme-changed', renderDashboardCharts);
</script>
@endpush
