<?php

namespace App\Usecase\Budgeting;

use App\Constants\DatabaseConst;
use App\Usecase\Usecase;
use Illuminate\Support\Facades\DB;

class ComparisonUsecase extends Usecase
{
    public const MONTH_NAMES = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public function compare(int $year, array $months, int $startDay, int $endDay, string $mode, ?int $categoryId = null): array
    {
        $months = array_values(array_unique(array_filter(array_map('intval', $months), fn ($m) => $m >= 1 && $m <= 12)));
        sort($months);
        if (empty($months)) {
            $months = [(int) now()->month];
        }

        $startDay = max(1, min(31, $startDay));
        $endDay = max($startDay, min(31, $endDay));
        $mode = $mode === 'expense' ? 'expense' : 'financial';

        $yearStart = sprintf('%04d-01-01', $year);
        $yearEnd = sprintf('%04d-12-31', $year);

        $matrix = [];
        for ($d = $startDay; $d <= $endDay; $d++) {
            foreach ($months as $m) {
                $matrix[$d][$m] = $mode === 'financial'
                    ? ['income' => 0, 'expense' => 0, 'balance' => 0, 'net' => 0]
                    : ['expense' => 0];
            }
        }

        if ($mode === 'financial') {
            $reports = DB::table(DatabaseConst::DAILY_REPORTS())
                ->whereBetween('report_date', [$yearStart, $yearEnd])
                ->whereRaw('EXTRACT(MONTH FROM report_date)::int = ANY(?)', ['{'.implode(',', $months).'}'])
                ->whereRaw('EXTRACT(DAY FROM report_date)::int BETWEEN ? AND ?', [$startDay, $endDay])
                ->select(
                    DB::raw('EXTRACT(MONTH FROM report_date)::int as m'),
                    DB::raw('EXTRACT(DAY FROM report_date)::int as d'),
                    'manual_income',
                    'total_balance'
                )
                ->get();

            foreach ($reports as $r) {
                $matrix[(int) $r->d][(int) $r->m]['income'] = (int) $r->manual_income;
                $matrix[(int) $r->d][(int) $r->m]['balance'] = (int) $r->total_balance;
            }

            $expenses = DB::table(DatabaseConst::EXPENSES())
                ->whereBetween('expense_date', [$yearStart, $yearEnd])
                ->whereRaw('EXTRACT(MONTH FROM expense_date)::int = ANY(?)', ['{'.implode(',', $months).'}'])
                ->whereRaw('EXTRACT(DAY FROM expense_date)::int BETWEEN ? AND ?', [$startDay, $endDay])
                ->select(
                    DB::raw('EXTRACT(MONTH FROM expense_date)::int as m'),
                    DB::raw('EXTRACT(DAY FROM expense_date)::int as d'),
                    DB::raw('SUM(amount) as total')
                )
                ->groupBy(DB::raw('EXTRACT(MONTH FROM expense_date)::int'), DB::raw('EXTRACT(DAY FROM expense_date)::int'))
                ->get();

            foreach ($expenses as $e) {
                $matrix[(int) $e->d][(int) $e->m]['expense'] = (int) $e->total;
            }

            $columnTotals = [];
            foreach ($months as $m) {
                $sumInc = 0;
                $sumExp = 0;
                for ($d = $startDay; $d <= $endDay; $d++) {
                    $inc = $matrix[$d][$m]['income'];
                    $exp = $matrix[$d][$m]['expense'];
                    $matrix[$d][$m]['net'] = $inc - $exp;
                    $sumInc += $inc;
                    $sumExp += $exp;
                }
                $columnTotals[$m] = [
                    'income' => $sumInc,
                    'expense' => $sumExp,
                    'net' => $sumInc - $sumExp,
                ];
            }
        } else {
            $expenses = DB::table(DatabaseConst::EXPENSES())
                ->whereBetween('expense_date', [$yearStart, $yearEnd])
                ->whereRaw('EXTRACT(MONTH FROM expense_date)::int = ANY(?)', ['{'.implode(',', $months).'}'])
                ->whereRaw('EXTRACT(DAY FROM expense_date)::int BETWEEN ? AND ?', [$startDay, $endDay])
                ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
                ->select(
                    DB::raw('EXTRACT(MONTH FROM expense_date)::int as m'),
                    DB::raw('EXTRACT(DAY FROM expense_date)::int as d'),
                    DB::raw('SUM(amount) as total')
                )
                ->groupBy(DB::raw('EXTRACT(MONTH FROM expense_date)::int'), DB::raw('EXTRACT(DAY FROM expense_date)::int'))
                ->get();

            foreach ($expenses as $e) {
                $matrix[(int) $e->d][(int) $e->m]['expense'] = (int) $e->total;
            }

            $columnTotals = [];
            foreach ($months as $m) {
                $sumExp = 0;
                for ($d = $startDay; $d <= $endDay; $d++) {
                    $sumExp += $matrix[$d][$m]['expense'];
                }
                $columnTotals[$m] = ['expense' => $sumExp];
            }
        }

        $availableYears = DB::table(DatabaseConst::DAILY_REPORTS())
            ->selectRaw('DISTINCT EXTRACT(YEAR FROM report_date)::int as y')
            ->orderByDesc('y')
            ->pluck('y')
            ->all();
        if (! in_array((int) now()->year, $availableYears, true)) {
            array_unshift($availableYears, (int) now()->year);
        }

        return [
            'year' => $year,
            'months' => $months,
            'start_day' => $startDay,
            'end_day' => $endDay,
            'mode' => $mode,
            'category_id' => $categoryId,
            'matrix' => $matrix,
            'column_totals' => $columnTotals,
            'available_years' => $availableYears,
            'month_names' => self::MONTH_NAMES,
        ];
    }
}
