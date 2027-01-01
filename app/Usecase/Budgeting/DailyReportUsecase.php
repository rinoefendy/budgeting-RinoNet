<?php

namespace App\Usecase\Budgeting;

use App\Constants\DatabaseConst;
use App\Usecase\Usecase;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DailyReportUsecase extends Usecase
{
    public function getMonthlyList(string $monthKey): array
    {
        $start = Carbon::createFromFormat('Y-m-d', $monthKey.'-01')->startOfMonth()->toDateString();
        $end = Carbon::createFromFormat('Y-m-d', $monthKey.'-01')->endOfMonth()->toDateString();

        $reports = DB::table(DatabaseConst::DAILY_REPORTS())
            ->whereBetween('report_date', [$start, $end])
            ->orderByDesc('report_date')
            ->get();

        $summary = [
            'count' => $reports->count(),
            'total_manual_income' => (int) $reports->sum('manual_income'),
            'total_billing_income' => (int) $reports->sum('billing_income'),
            'latest_balance' => (int) ($reports->first()->total_balance ?? 0),
            'latest_difference' => (int) ($reports->first()->balance_difference ?? 0),
        ];

        return [
            'reports' => $reports,
            'summary' => $summary,
        ];
    }

    public function getByDate(string $date): ?object
    {
        return DB::table(DatabaseConst::DAILY_REPORTS())
            ->where('report_date', $date)
            ->first();
    }

    public function upsert(array $input): object
    {
        $reportDate = $input['report_date'];
        $tripay = BudgetingHelper::parseRupiah($input['saldo_tripay'] ?? 0);
        $bsi = BudgetingHelper::parseRupiah($input['saldo_bsi'] ?? 0);
        $bca = BudgetingHelper::parseRupiah($input['saldo_bca'] ?? 0);
        $mandiri = BudgetingHelper::parseRupiah($input['saldo_mandiri'] ?? 0);
        $bri = BudgetingHelper::parseRupiah($input['saldo_bri'] ?? 0);
        $emoney = BudgetingHelper::parseRupiah($input['saldo_emoney'] ?? 0);
        $billingIncome = BudgetingHelper::parseRupiah($input['billing_income'] ?? 0);
        $manualIncome = BudgetingHelper::parseRupiah($input['manual_income'] ?? 0);

        $totalBalance = $tripay + $bsi + $bca + $mandiri + $bri + $emoney;
        $balanceDifference = $totalBalance - $billingIncome;

        $existing = $this->getByDate($reportDate);
        $now = now();
        $userId = Auth::id();

        DB::table(DatabaseConst::DAILY_REPORTS())->upsert(
            [[
                'report_date' => $reportDate,
                'saldo_tripay' => $tripay,
                'saldo_bsi' => $bsi,
                'saldo_bca' => $bca,
                'saldo_mandiri' => $mandiri,
                'saldo_bri' => $bri,
                'saldo_emoney' => $emoney,
                'billing_income' => $billingIncome,
                'manual_income' => $manualIncome,
                'total_balance' => $totalBalance,
                'balance_difference' => $balanceDifference,
                'created_by' => $existing ? $existing->created_by : $userId,
                'updated_by' => $userId,
                'created_at' => $existing ? $existing->created_at : $now,
                'updated_at' => $now,
            ]],
            ['report_date'],
            [
                'saldo_tripay', 'saldo_bsi', 'saldo_bca', 'saldo_mandiri', 'saldo_bri', 'saldo_emoney',
                'billing_income', 'manual_income', 'total_balance', 'balance_difference',
                'updated_by', 'updated_at',
            ]
        );

        BudgetingHelper::logActivity(
            $existing ? 'Ubah Laporan Kas' : 'Catat Laporan Kas',
            sprintf(
                'Tanggal %s: Total Uang %s, Pemasukan Manual %s, Selisih %s',
                $reportDate,
                BudgetingHelper::formatRupiah($totalBalance),
                BudgetingHelper::formatRupiah($manualIncome),
                BudgetingHelper::formatRupiah($balanceDifference)
            )
        );

        return $this->getByDate($reportDate);
    }
}
