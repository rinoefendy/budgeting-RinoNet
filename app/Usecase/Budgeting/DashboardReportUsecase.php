<?php

namespace App\Usecase\Budgeting;

use App\Constants\DatabaseConst;
use App\Usecase\Usecase;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardReportUsecase extends Usecase
{
    public function getDashboardData(string $monthKey): array
    {
        $selected = Carbon::createFromFormat('Y-m-d', $monthKey.'-01');
        $prev = $selected->copy()->subMonth();
        $prevMonthKey = $prev->format('Y-m');
        $year = (int) $selected->year;

        $curStartMonth = $selected->copy()->startOfMonth()->toDateString();
        $curEndMonth = $selected->copy()->endOfMonth()->toDateString();
        $prevStartMonth = $prev->copy()->startOfMonth()->toDateString();
        $prevEndMonth = $prev->copy()->endOfMonth()->toDateString();

        // Query 1: All budget categories & 3-period allocations
        $budgetRows = DB::table(DatabaseConst::BUDGET_CATEGORIES().' as c')
            ->leftJoin(DatabaseConst::BUDGET_ALLOCATIONS().' as a', 'a.category_id', '=', 'c.id')
            ->select('c.id', 'c.name', 'c.sort_order', 'a.period_key', DB::raw('COALESCE(a.amount, 0) as amount'))
            ->orderBy('c.sort_order')
            ->orderBy('c.name')
            ->get();

        $periodBudgetTotals = ['1-10' => 0, '11-20' => 0, '21-end' => 0];
        $budgetPerCat = [];
        foreach ($budgetRows as $r) {
            if ($r->period_key && isset($periodBudgetTotals[$r->period_key])) {
                $periodBudgetTotals[$r->period_key] += (int) $r->amount;
            }
            if (! isset($budgetPerCat[$r->id])) {
                $budgetPerCat[$r->id] = ['id' => $r->id, 'name' => $r->name, 'monthly_budget' => 0];
            }
            $budgetPerCat[$r->id]['monthly_budget'] += (int) $r->amount;
        }

        // Query 2: Daily reports for prev + current month (<= 62 rows)
        $drTwoMonths = DB::table(DatabaseConst::DAILY_REPORTS())
            ->whereBetween('report_date', [$prevStartMonth, $curEndMonth])
            ->select('report_date', 'manual_income', 'total_balance')
            ->orderBy('report_date')
            ->get();

        $prevPeriodIncome = ['1-10' => 0, '11-20' => 0, '21-end' => 0];
        $curPeriodIncome = ['1-10' => 0, '11-20' => 0, '21-end' => 0];
        $prevTotalIncome = 0;
        $curTotalIncome = 0;
        $latestCashBalance = 0;

        foreach ($drTwoMonths as $dr) {
            $day = (int) substr($dr->report_date, 8, 2);
            $pKey = $day <= 10 ? '1-10' : ($day <= 20 ? '11-20' : '21-end');
            $inc = (int) $dr->manual_income;

            if ($dr->report_date >= $curStartMonth) {
                $curPeriodIncome[$pKey] += $inc;
                $curTotalIncome += $inc;
                $latestCashBalance = (int) $dr->total_balance;
            } else {
                $prevPeriodIncome[$pKey] += $inc;
                $prevTotalIncome += $inc;
            }
        }

        // Query 3: Expenses for prev + current month
        $expTwoMonths = DB::table(DatabaseConst::EXPENSES().' as e')
            ->join(DatabaseConst::BUDGET_CATEGORIES().' as c', 'c.id', '=', 'e.category_id')
            ->whereBetween('e.expense_date', [$prevStartMonth, $curEndMonth])
            ->select('e.expense_date', 'e.category_id', 'e.amount', 'c.name as category_name', 'c.is_profit_withdrawal')
            ->get();

        $curPeriodExpense = ['1-10' => 0, '11-20' => 0, '21-end' => 0];
        $prevTotalExpense = 0;
        $prevWithdrawal = 0;
        $curTotalExpense = 0;
        $curWithdrawal = 0;
        $operatingCatTotals = [];
        $actualPerCat = [];
        $todayStr = now()->toDateString();
        $todayExpense = 0;

        foreach ($expTwoMonths as $ex) {
            $amt = (int) $ex->amount;
            $isW = (bool) $ex->is_profit_withdrawal;

            if ($ex->expense_date === $todayStr) {
                $todayExpense += $amt;
            }

            if ($ex->expense_date >= $curStartMonth) {
                $day = (int) substr($ex->expense_date, 8, 2);
                $pKey = $day <= 10 ? '1-10' : ($day <= 20 ? '11-20' : '21-end');
                $curPeriodExpense[$pKey] += $amt;
                $curTotalExpense += $amt;
                if ($isW) {
                    $curWithdrawal += $amt;
                } else {
                    $operatingCatTotals[$ex->category_name] = ($operatingCatTotals[$ex->category_name] ?? 0) + $amt;
                }
                $actualPerCat[$ex->category_id] = ($actualPerCat[$ex->category_id] ?? 0) + $amt;
            } else {
                $prevTotalExpense += $amt;
                if ($isW) {
                    $prevWithdrawal += $amt;
                }
            }
        }

        if ($todayStr < $prevStartMonth || $todayStr > $curEndMonth) {
            $todayExpense = (int) DB::table(DatabaseConst::EXPENSES())
                ->where('expense_date', $todayStr)
                ->sum('amount');
        }

        // Build 3 Checkpoints
        $checkpoints = [];
        foreach (BudgetingHelper::PERIODS as $periodKey) {
            $prevInc = $prevPeriodIncome[$periodKey];
            $curInc = $curPeriodIncome[$periodKey];
            $curExp = $curPeriodExpense[$periodKey];
            $periodBudget = $periodBudgetTotals[$periodKey];
            $targetProfit = $prevInc - $periodBudget;
            $realProfit = $curInc - $curExp;

            $checkpoints[] = [
                'period_key' => $periodKey,
                'label' => BudgetingHelper::periodLabel($periodKey),
                'prev_income' => $prevInc,
                'income' => $curInc,
                'expense' => $curExp,
                'period_budget' => $periodBudget,
                'target_profit' => $targetProfit,
                'real_profit' => $realProfit,
                'is_on_target' => $realProfit >= $targetProfit,
            ];
        }

        $curLaba = $curTotalIncome - $curTotalExpense;
        $prevLaba = $prevTotalIncome - $prevTotalExpense;

        $monthlyCards = [
            'income' => $this->withDelta($curTotalIncome, $prevTotalIncome),
            'expense' => $this->withDelta($curTotalExpense, $prevTotalExpense),
            'profit_withdrawal' => $this->withDelta($curWithdrawal, $prevWithdrawal),
            'laba' => $this->withDelta($curLaba, $prevLaba),
            'laba_usaha' => $this->withDelta($curLaba + $curWithdrawal, $prevLaba + $prevWithdrawal),
        ];

        // Query 4 & 5: Annual 12-month sums
        $monthLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $incomeByMonth = array_fill(1, 12, 0);
        $expenseByMonth = array_fill(1, 12, 0);
        $withdrawalByMonth = array_fill(1, 12, 0);

        $yearStart = sprintf('%04d-01-01', $year);
        $yearEnd = sprintf('%04d-12-31', $year);

        $drMonthly = DB::table(DatabaseConst::DAILY_REPORTS())
            ->whereBetween('report_date', [$yearStart, $yearEnd])
            ->select(DB::raw('EXTRACT(MONTH FROM report_date)::int as m'), DB::raw('SUM(manual_income) as total'))
            ->groupBy(DB::raw('EXTRACT(MONTH FROM report_date)::int'))
            ->get();
        foreach ($drMonthly as $r) {
            $incomeByMonth[(int) $r->m] = (int) $r->total;
        }

        $expMonthly = DB::table(DatabaseConst::EXPENSES().' as e')
            ->join(DatabaseConst::BUDGET_CATEGORIES().' as c', 'c.id', '=', 'e.category_id')
            ->whereBetween('e.expense_date', [$yearStart, $yearEnd])
            ->select(
                DB::raw('EXTRACT(MONTH FROM e.expense_date)::int as m'),
                DB::raw('SUM(e.amount) as total'),
                DB::raw('SUM(CASE WHEN c.is_profit_withdrawal THEN e.amount ELSE 0 END) as withdrawal_total')
            )
            ->groupBy(DB::raw('EXTRACT(MONTH FROM e.expense_date)::int'))
            ->get();
        foreach ($expMonthly as $r) {
            $expenseByMonth[(int) $r->m] = (int) $r->total;
            $withdrawalByMonth[(int) $r->m] = (int) $r->withdrawal_total;
        }

        $labaUsahaByMonth = [];
        for ($m = 1; $m <= 12; $m++) {
            $labaUsahaByMonth[] = ($incomeByMonth[$m] - $expenseByMonth[$m]) + $withdrawalByMonth[$m];
        }

        arsort($operatingCatTotals);
        $totalOperatingExpense = array_sum($operatingCatTotals);
        $topCategories = [];
        foreach (array_slice($operatingCatTotals, 0, 5, true) as $name => $total) {
            $topCategories[] = [
                'name' => $name,
                'total' => $total,
                'percent' => $totalOperatingExpense > 0 ? round(($total / $totalOperatingExpense) * 100, 1) : 0.0,
            ];
        }

        $bvaLabels = [];
        $bvaBudget = [];
        $bvaActual = [];
        foreach ($budgetPerCat as $cat) {
            $b = $cat['monthly_budget'];
            $a = $actualPerCat[$cat['id']] ?? 0;
            if ($b === 0 && $a === 0) {
                continue;
            }
            $bvaLabels[] = $cat['name'];
            $bvaBudget[] = $b;
            $bvaActual[] = $a;
        }

        $curPeriodKey = BudgetingHelper::currentPeriodKey();

        return [
            'month' => $monthKey,
            'prev_month' => $prevMonthKey,
            'year' => $year,
            'latest_cash_balance' => $latestCashBalance,
            'operating_expense' => $totalOperatingExpense,
            'today_expense' => $todayExpense,
            'current_period_key' => $curPeriodKey,
            'current_period_expense' => $curPeriodExpense[$curPeriodKey],
            'year_expense' => (int) array_sum($expenseByMonth),
            'top_categories' => $topCategories,
            'checkpoints' => $checkpoints,
            'monthly_cards' => $monthlyCards,
            'charts' => [
                'month_labels' => $monthLabels,
                'income_vs_expense' => [
                    'income' => array_values($incomeByMonth),
                    'expense' => array_values($expenseByMonth),
                ],
                'laba_usaha' => $labaUsahaByMonth,
                'category_donut' => [
                    'labels' => array_keys($operatingCatTotals),
                    'values' => array_values($operatingCatTotals),
                ],
                'budget_vs_actual' => [
                    'labels' => $bvaLabels,
                    'budget' => $bvaBudget,
                    'actual' => $bvaActual,
                ],
            ],
        ];
    }

    private function withDelta(int $current, int $previous): array
    {
        $diff = $current - $previous;
        $pct = $previous !== 0 ? round(($diff / abs($previous)) * 100, 1) : null;

        return [
            'current' => $current,
            'previous' => $previous,
            'diff' => $diff,
            'percent' => $pct,
        ];
    }
}
