@extends('_admin.budgeting.layout')

@php
    use App\Usecase\Budgeting\BudgetingHelper;
    $monthNames = $data['month_names'];
    $selectedMonths = $data['months'];
    $mode = $data['mode'];

    // Find max expense in matrix for subtle heatmap scaling
    $maxExpCell = 0;
    if ($mode === 'expense') {
        for ($d = $data['start_day']; $d <= $data['end_day']; $d++) {
            foreach ($selectedMonths as $mNum) {
                $v = (int) ($data['matrix'][$d][$mNum]['expense'] ?? 0);
                if ($v > $maxExpCell) $maxExpCell = $v;
            }
        }
    }
@endphp

@section('content')
    @include('_admin.budgeting._tabs_dashboard')

    <div class="mb-5">
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Perbandingan Lintas Bulan</h1>
        <p class="text-sm text-slate-600 dark:text-slate-400 mt-0.5">Bandingkan kondisi keuangan atau pengeluaran antar bulan pada rentang tanggal yang sama.</p>
    </div>

    {{-- Filter Form with 1-Click Period Presets --}}
    <form id="cmp-form" method="GET" action="{{ route('admin.comparison.index') }}" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-5 mb-5 space-y-4">
        {{-- 1-Click Range Presets --}}
        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100 dark:border-slate-800">
            <span class="text-xs font-bold text-slate-500 dark:text-slate-400">Preset Cepat Rentang Tanggal:</span>
            <div class="flex flex-wrap gap-1.5">
                @foreach ([
                    [1, 10, 'Periode 1 (1 - 10)'],
                    [11, 20, 'Periode 2 (11 - 20)'],
                    [21, 31, 'Periode 3 (21 - 31)'],
                    [1, 31, 'Full Bulan (1 - 31)'],
                ] as [$ps, $pe, $plabel])
                    @php $isPresetActive = $data['start_day'] === $ps && $data['end_day'] === $pe; @endphp
                    <button type="button" onclick="applyDayPreset({{ $ps }}, {{ $pe }})" class="min-h-[36px] px-3 rounded-lg text-xs font-bold border {{ $isPresetActive ? 'bg-primary-600 border-primary-600 text-white' : 'border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                        {{ $plabel }}
                    </button>
                @endforeach
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label for="cmp-year" class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Tahun</label>
                <select id="cmp-year" name="year" class="w-full rounded-lg px-3 py-2 bg-white dark:bg-slate-950 text-sm">
                    @foreach ($data['available_years'] as $y)
                        <option value="{{ $y }}" @selected($data['year'] === $y)>{{ $y }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="cmp-start-day" class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Dari Tanggal</label>
                <input id="cmp-start-day" type="number" name="start_day" min="1" max="31" value="{{ $data['start_day'] }}" class="w-full rounded-lg px-3 py-2 num bg-white dark:bg-slate-950 text-sm">
            </div>
            <div>
                <label for="cmp-end-day" class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Sampai Tanggal</label>
                <input id="cmp-end-day" type="number" name="end_day" min="1" max="31" value="{{ $data['end_day'] }}" class="w-full rounded-lg px-3 py-2 num bg-white dark:bg-slate-950 text-sm">
            </div>
            <div id="cmp-category-wrap" class="{{ $mode === 'expense' ? '' : 'opacity-50' }}">
                <label for="cmp-category" class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Filter Kategori (Mode Pengeluaran)</label>
                <select id="cmp-category" name="category_id" class="w-full rounded-lg px-3 py-2 bg-white dark:bg-slate-950 text-sm">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected($data['category_id'] === $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <fieldset>
            <legend class="text-xs font-semibold text-slate-600 dark:text-slate-400 mb-2">Mode Perbandingan</legend>
            <div class="flex flex-wrap gap-3">
                <label class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 text-sm font-semibold">
                    <input type="radio" name="mode" value="financial" @checked($mode === 'financial') onchange="toggleCmpCategory()">
                    <span>Kondisi Keuangan (Masuk / Keluar / Net)</span>
                </label>
                <label class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 text-sm font-semibold">
                    <input type="radio" name="mode" value="expense" @checked($mode === 'expense') onchange="toggleCmpCategory()">
                    <span>Pengeluaran (Heatmap & Saring Kategori)</span>
                </label>
            </div>
        </fieldset>

        <fieldset>
            <legend class="text-xs font-semibold text-slate-600 dark:text-slate-400 mb-2">Pilih Bulan</legend>
            <div class="grid grid-cols-3 sm:grid-cols-6 lg:grid-cols-12 gap-2">
                @foreach ($monthNames as $mNum => $mName)
                    <label class="inline-flex items-center gap-1.5 px-2.5 py-2 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-semibold hover:bg-slate-50 dark:hover:bg-slate-800">
                        <input type="checkbox" name="months[]" value="{{ $mNum }}" @checked(in_array($mNum, $selectedMonths, true)) class="rounded text-primary-600">
                        <span>{{ substr($mName, 0, 3) }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        <div class="flex justify-end">
            <button type="submit" class="btn-rn-primary min-h-[44px] px-5 rounded-xl text-sm font-bold">
                Tampilkan Tabel Silang
            </button>
        </div>
    </form>

    {{-- Cross-Tab Matrix with Visual Heatmap --}}
    <section aria-labelledby="cmp-table-heading" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
            <h2 id="cmp-table-heading" class="text-sm font-bold text-slate-900 dark:text-white">
                Tabel Silang Tanggal {{ $data['start_day'] }} - {{ $data['end_day'] }} Tahun {{ $data['year'] }}
                ({{ $mode === 'financial' ? 'Kondisi Keuangan' : 'Pengeluaran' }})
            </h2>
        </div>

        <div tabindex="0" role="region" aria-labelledby="cmp-table-heading" class="table-scroll-region max-h-[65vh]">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs uppercase tracking-wide">
                    <tr>
                        <th scope="col" class="sticky-col bg-slate-50 dark:bg-slate-800 px-4 py-3 font-semibold border-b border-slate-200 dark:border-slate-700">Tgl</th>
                        @foreach ($selectedMonths as $mNum)
                            <th scope="col" class="px-4 py-3 text-right font-semibold border-b border-slate-200 dark:border-slate-700 whitespace-nowrap">{{ $monthNames[$mNum] }} {{ $data['year'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @for ($d = $data['start_day']; $d <= $data['end_day']; $d++)
                        <tr>
                            <th scope="row" class="sticky-col bg-white dark:bg-slate-900 px-4 py-2.5 font-bold num whitespace-nowrap border-r border-slate-100 dark:border-slate-800">Tgl {{ $d }}</th>
                            @foreach ($selectedMonths as $mNum)
                                @php
                                    $cell = $data['matrix'][$d][$mNum];
                                    $cellTint = '';
                                    if ($mode === 'financial') {
                                        if ($cell['net'] < 0) {
                                            $cellTint = 'bg-rose-50/60 dark:bg-rose-950/25';
                                        } elseif ($cell['net'] > 0) {
                                            $cellTint = 'bg-emerald-50/40 dark:bg-emerald-950/20';
                                        }
                                    } else {
                                        $ratio = $maxExpCell > 0 ? ($cell['expense'] / $maxExpCell) : 0;
                                        if ($ratio >= 0.7) {
                                            $cellTint = 'bg-rose-100/70 dark:bg-rose-950/50';
                                        } elseif ($ratio >= 0.3) {
                                            $cellTint = 'bg-amber-50/80 dark:bg-amber-950/30';
                                        } elseif ($cell['expense'] > 0) {
                                            $cellTint = 'bg-primary-50/40 dark:bg-primary-950/20';
                                        }
                                    }
                                @endphp
                                <td class="px-4 py-2.5 text-right num whitespace-nowrap align-top {{ $cellTint }}">
                                    @if ($mode === 'financial')
                                        <div class="text-xs text-primary-700 dark:text-primary-400">+{{ BudgetingHelper::formatRupiah($cell['income'], false) }}</div>
                                        <div class="text-xs text-rose-700 dark:text-rose-400">-{{ BudgetingHelper::formatRupiah($cell['expense'], false) }}</div>
                                        <div class="text-xs font-bold {{ $cell['net'] >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400' }}">
                                            {{ BudgetingHelper::formatRupiah($cell['net'], false) }}
                                        </div>
                                    @else
                                        <span class="{{ $cell['expense'] > 0 ? 'font-bold text-slate-900 dark:text-white' : 'text-slate-400' }}">
                                            {{ BudgetingHelper::formatRupiah($cell['expense']) }}
                                        </span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endfor
                </tbody>
                <tfoot class="bg-slate-50 dark:bg-slate-800/90 font-bold">
                    <tr>
                        <th scope="row" class="sticky-col bg-slate-50 dark:bg-slate-800 px-4 py-3 border-t border-slate-200 dark:border-slate-700">Total</th>
                        @foreach ($selectedMonths as $mNum)
                            @php $tot = $data['column_totals'][$mNum]; @endphp
                            <td class="px-4 py-3 text-right num border-t border-slate-200 dark:border-slate-700 whitespace-nowrap">
                                @if ($mode === 'financial')
                                    <div class="text-xs text-primary-700 dark:text-primary-400">Masuk: {{ BudgetingHelper::formatRupiah($tot['income']) }}</div>
                                    <div class="text-xs text-rose-700 dark:text-rose-400">Keluar: {{ BudgetingHelper::formatRupiah($tot['expense']) }}</div>
                                    <div class="text-sm {{ $tot['net'] >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400' }}">
                                        Net: {{ BudgetingHelper::formatRupiah($tot['net']) }}
                                    </div>
                                @else
                                    <span class="text-slate-900 dark:text-white">{{ BudgetingHelper::formatRupiah($tot['expense']) }}</span>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>
@endsection

@push('scripts')
<script>
    function toggleCmpCategory() {
        const isExp = document.querySelector('input[name="mode"]:checked')?.value === 'expense';
        document.getElementById('cmp-category-wrap').classList.toggle('opacity-50', !isExp);
    }

    function applyDayPreset(start, end) {
        document.getElementById('cmp-start-day').value = start;
        document.getElementById('cmp-end-day').value = end;
        document.getElementById('cmp-form').submit();
    }
</script>
@endpush
