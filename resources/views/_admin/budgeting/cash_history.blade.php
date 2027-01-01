@extends('_admin.budgeting.layout')

@php
    use App\Usecase\Budgeting\BudgetingHelper;
    $latest = $reports->first();
    $latestTotal = (int) ($latest->total_balance ?? 0);
    $channels = [
        ['key' => 'saldo_tripay', 'label' => 'Tripay'],
        ['key' => 'saldo_bsi', 'label' => 'BSI'],
        ['key' => 'saldo_bca', 'label' => 'BCA'],
        ['key' => 'saldo_mandiri', 'label' => 'Mandiri'],
        ['key' => 'saldo_bri', 'label' => 'BRI'],
        ['key' => 'saldo_emoney', 'label' => 'E-Money'],
    ];
@endphp

@section('context_hint')
    Klik tombol Rincian Bank pada baris tanggal atau gunakan tombol global untuk menampilkan semua saluran
@endsection

@section('content')
    @include('_admin.budgeting._tabs_history')

    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Riwayat Kas & Likuiditas</h1>
            <p class="text-sm text-slate-600 dark:text-slate-400 mt-0.5">Posisi 6 saluran terakhir dan rekap selisih kas harian bulan {{ $month }}.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" id="toggle-all-banks-btn" onclick="toggleAllBankRows()" class="btn-rn-glass min-h-[44px] px-4 rounded-xl text-sm font-bold">
                Tampilkan Semua Rincian Bank
            </button>
            <button type="button" onclick="openGlobalCashDialog()" class="btn-rn-primary min-h-[44px] px-4 rounded-xl text-sm font-bold">
                + Catat Kas
            </button>
        </div>
    </div>

    {{-- 6-CHANNEL LIQUIDITY BOARD --}}
    <section aria-labelledby="liquidity-heading" class="mb-6">
        <div class="flex flex-wrap items-baseline justify-between gap-2 mb-2.5">
            <h2 id="liquidity-heading" class="text-sm font-bold text-slate-900 dark:text-white">
                Posisi Likuiditas 6 Saluran {{ $latest ? '(Per ' . $latest->report_date . ')' : '' }}
            </h2>
            <div class="text-xs text-slate-500 dark:text-slate-400 num">
                Total Uang Terakhir: <strong class="text-slate-900 dark:text-white">{{ BudgetingHelper::formatRupiah($latestTotal) }}</strong>
                <span class="mx-1.5">|</span>
                Total Pemasukan Manual ({{ $month }}): <strong class="text-primary-700 dark:text-primary-400">{{ BudgetingHelper::formatRupiah($summary['total_manual_income']) }}</strong>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            @foreach ($channels as $ch)
                @php
                    $val = (int) ($latest->{$ch['key']} ?? 0);
                    $share = $latestTotal > 0 ? round(($val / $latestTotal) * 100, 1) : 0;
                @endphp
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-3.5">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-bold text-slate-600 dark:text-slate-400">{{ $ch['label'] }}</span>
                        <span class="num font-semibold text-primary-700 dark:text-primary-400">{{ $share }}%</span>
                    </div>
                    <div class="text-base font-extrabold num text-slate-900 dark:text-white mt-1.5">
                        {{ BudgetingHelper::formatRupiah($val) }}
                    </div>
                    <div class="mt-2 w-full h-1.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                        <div class="h-full bg-primary-600 dark:bg-primary-400 rounded-full" style="width: {{ min(100, $share) }}%"></div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- COMPACT DAILY LEDGER WITH EXPANDABLE BANK BREAKDOWN --}}
    <section aria-labelledby="cash-ledger-heading" class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
            <h2 id="cash-ledger-heading" class="text-sm font-bold text-slate-900 dark:text-white">
                Laporan Kas Harian ({{ $summary['count'] }} hari tercatat)
            </h2>
        </div>

        @if ($reports->isEmpty())
            <div class="p-10 text-center">
                <p class="text-sm text-slate-600 dark:text-slate-400 mb-4">Belum ada laporan kas untuk bulan {{ $month }}.</p>
                <button type="button" onclick="openGlobalCashDialog()" class="min-h-[44px] px-4 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold">
                    Catat Kas Pertama
                </button>
            </div>
        @else
            <div tabindex="0" role="region" aria-labelledby="cash-ledger-heading" class="table-scroll-region max-h-[65vh]">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs uppercase tracking-wide">
                        <tr>
                            <th scope="col" class="sticky-col bg-slate-50 dark:bg-slate-800 px-4 py-3 font-semibold border-b border-slate-200 dark:border-slate-700">Tanggal</th>
                            <th scope="col" class="px-4 py-3 text-right font-semibold border-b border-slate-200 dark:border-slate-700">Total Uang (6 Saluran)</th>
                            <th scope="col" class="px-4 py-3 text-right font-semibold border-b border-slate-200 dark:border-slate-700">Pemasukan Billing</th>
                            <th scope="col" class="px-4 py-3 text-right font-semibold border-b border-slate-200 dark:border-slate-700">Pemasukan Manual</th>
                            <th scope="col" class="px-4 py-3 text-right font-semibold border-b border-slate-200 dark:border-slate-700">Selisih</th>
                            <th scope="col" class="px-4 py-3 text-right font-semibold border-b border-slate-200 dark:border-slate-700">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach ($reports as $r)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <th scope="row" class="sticky-col bg-white dark:bg-slate-900 px-4 py-3 font-bold num whitespace-nowrap">
                                    {{ $r->report_date }}
                                </th>
                                <td class="px-4 py-3 text-right num font-extrabold text-slate-900 dark:text-white whitespace-nowrap">
                                    {{ BudgetingHelper::formatRupiah((int) $r->total_balance) }}
                                </td>
                                <td class="px-4 py-3 text-right num text-slate-600 dark:text-slate-400 whitespace-nowrap">
                                    {{ BudgetingHelper::formatRupiah((int) $r->billing_income) }}
                                </td>
                                <td class="px-4 py-3 text-right num font-semibold text-primary-700 dark:text-primary-400 whitespace-nowrap">
                                    {{ BudgetingHelper::formatRupiah((int) $r->manual_income) }}
                                </td>
                                <td class="px-4 py-3 text-right num font-bold whitespace-nowrap {{ (int) $r->balance_difference >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400' }}">
                                    {{ BudgetingHelper::formatRupiah((int) $r->balance_difference) }}
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" onclick="toggleSingleBankRow('bank-row-{{ $r->id }}')" class="min-h-[36px] px-2.5 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800">
                                            Rincian
                                        </button>
                                        <button type="button" onclick='openGlobalCashDialog(@json($r))' class="min-h-[36px] px-3 rounded-lg border border-primary-600 text-xs font-semibold text-primary-700 dark:text-primary-300 hover:bg-primary-50 dark:hover:bg-primary-950/40">
                                            Ubah
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr id="bank-row-{{ $r->id }}" class="bank-detail-row hidden bg-slate-50/80 dark:bg-slate-800/40">
                                <td colspan="6" class="px-5 py-3">
                                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2 text-xs">
                                        @foreach ($channels as $ch)
                                            <div class="px-3 py-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                                                <div class="text-slate-500 dark:text-slate-400">{{ $ch['label'] }}</div>
                                                <div class="font-bold num text-slate-900 dark:text-white mt-0.5">{{ BudgetingHelper::formatRupiah((int) $r->{$ch['key']}) }}</div>
                                            </div>
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection

@push('scripts')
<script>
    function toggleSingleBankRow(id) {
        const row = document.getElementById(id);
        if (row) row.classList.toggle('hidden');
    }

    function applyAllBankRows(show) {
        document.querySelectorAll('.bank-detail-row').forEach(r => r.classList.toggle('hidden', !show));
        const btn = document.getElementById('toggle-all-banks-btn');
        if (btn) btn.textContent = show ? 'Sembunyikan Semua Rincian Bank' : 'Tampilkan Semua Rincian Bank';
    }

    function toggleAllBankRows() {
        const cur = localStorage.getItem('rinonet_expand_banks') === '1';
        localStorage.setItem('rinonet_expand_banks', cur ? '0' : '1');
        applyAllBankRows(!cur);
    }

    document.addEventListener('DOMContentLoaded', () => {
        applyAllBankRows(localStorage.getItem('rinonet_expand_banks') === '1');
    });
</script>
@endpush
