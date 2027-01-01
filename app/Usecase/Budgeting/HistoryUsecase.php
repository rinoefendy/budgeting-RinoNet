<?php

namespace App\Usecase\Budgeting;

use App\Constants\DatabaseConst;
use App\Usecase\Usecase;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class HistoryUsecase extends Usecase
{
    /**
     * Unified Expense-Manager-style chronological history grouped by date + monthly calendar matrix.
     */
    public function getMonthlyTimeline(string $monthKey, string $direction = 'all', ?int $categoryId = null, ?string $search = null, ?string $selectedDate = null): array
    {
        $base = Carbon::createFromFormat('Y-m-d', $monthKey.'-01');
        $start = $base->copy()->startOfMonth()->toDateString();
        $end = $base->copy()->endOfMonth()->toDateString();
        $daysInMonth = $base->daysInMonth;
        $firstWeekdayIso = (int) $base->copy()->startOfMonth()->isoWeekday(); // 1=Mon..7=Sun

        // 1. Fetch all daily incomes for the month
        $dailyReports = DB::table(DatabaseConst::DAILY_REPORTS())
            ->whereBetween('report_date', [$start, $end])
            ->orderByDesc('report_date')
            ->get();

        // 2. Fetch all expenses for the month
        $expenses = DB::table(DatabaseConst::EXPENSES().' as e')
            ->join(DatabaseConst::BUDGET_CATEGORIES().' as c', 'c.id', '=', 'e.category_id')
            ->whereBetween('e.expense_date', [$start, $end])
            ->select('e.*', 'c.name as category_name', 'c.type as category_type', 'c.is_profit_withdrawal')
            ->orderByDesc('e.expense_date')
            ->orderByDesc('e.id')
            ->get();

        // 3. Build calendar day summary (always reflects full month before date filter)
        $calendarDays = [];
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $dateStr = sprintf('%s-%02d', $monthKey, $d);
            $calendarDays[$dateStr] = [
                'day' => $d,
                'date' => $dateStr,
                'in' => 0,
                'out' => 0,
                'net' => 0,
                'count' => 0,
            ];
        }

        foreach ($dailyReports as $r) {
            $inc = (int) $r->manual_income;
            if ($inc > 0 && isset($calendarDays[$r->report_date])) {
                $calendarDays[$r->report_date]['in'] += $inc;
                $calendarDays[$r->report_date]['count']++;
            }
        }

        foreach ($expenses as $e) {
            $amt = (int) $e->amount;
            if (isset($calendarDays[$e->expense_date])) {
                $calendarDays[$e->expense_date]['out'] += $amt;
                $calendarDays[$e->expense_date]['count']++;
            }
        }

        foreach ($calendarDays as &$dayInfo) {
            $dayInfo['net'] = $dayInfo['in'] - $dayInfo['out'];
        }
        unset($dayInfo);

        // 4. Build filtered unified timeline items
        $items = collect();

        if ($direction !== 'out' && ! $categoryId) {
            foreach ($dailyReports as $r) {
                $inc = (int) $r->manual_income;
                if ($inc <= 0) {
                    continue;
                }
                if ($selectedDate && $r->report_date !== $selectedDate) {
                    continue;
                }
                if ($search && stripos('Pemasukan Harian Kas Manual', $search) === false && stripos($r->report_date, $search) === false) {
                    continue;
                }
                $items->push((object) [
                    'date' => $r->report_date,
                    'direction' => 'in',
                    'title' => 'Pemasukan Harian (Kas Manual)',
                    'subtitle' => 'Total 6 saluran: '.BudgetingHelper::formatRupiah((int) $r->total_balance),
                    'category' => 'Kas Masuk',
                    'amount' => $inc,
                    'record_type' => 'cash',
                    'record' => $r,
                ]);
            }
        }

        if ($direction !== 'in') {
            foreach ($expenses as $e) {
                if ($selectedDate && $e->expense_date !== $selectedDate) {
                    continue;
                }
                if ($categoryId && (int) $e->category_id !== $categoryId) {
                    continue;
                }
                if ($search && stripos($e->name, $search) === false && stripos($e->category_name, $search) === false) {
                    continue;
                }
                $items->push((object) [
                    'date' => $e->expense_date,
                    'direction' => 'out',
                    'title' => $e->name,
                    'subtitle' => $e->category_type,
                    'category' => $e->category_name,
                    'is_profit_withdrawal' => (bool) $e->is_profit_withdrawal,
                    'amount' => (int) $e->amount,
                    'record_type' => 'expense',
                    'record' => $e,
                ]);
            }
        }

        // Group by date descending with daily subtotals
        $grouped = $items
            ->sortByDesc('date')
            ->groupBy('date')
            ->map(function ($dayItems, $dateStr) {
                $inSum = (int) $dayItems->where('direction', 'in')->sum('amount');
                $outSum = (int) $dayItems->where('direction', 'out')->sum('amount');

                return [
                    'date' => $dateStr,
                    'label' => Carbon::createFromFormat('Y-m-d', $dateStr)->translatedFormat('l, d M Y'),
                    'in' => $inSum,
                    'out' => $outSum,
                    'net' => $inSum - $outSum,
                    'items' => $dayItems->values(),
                ];
            })
            ->values();

        // Category breakdown (Foto 2: Nama Kategori | Nominal | %)
        $filteredExpenses = $items->where('direction', 'out');
        $filteredOutTotal = (int) $filteredExpenses->sum('amount');
        $categoryBreakdown = $filteredExpenses
            ->groupBy('category')
            ->map(function ($rows, $catName) use ($filteredOutTotal) {
                $sum = (int) $rows->sum('amount');
                $catId = (int) ($rows->first()->record->category_id ?? 0);

                return [
                    'category_id' => $catId,
                    'name' => $catName,
                    'total' => $sum,
                    'count' => $rows->count(),
                    'percent' => $filteredOutTotal > 0 ? round(($sum / $filteredOutTotal) * 100, 2) : 0.0,
                ];
            })
            ->sortByDesc('total')
            ->values();

        return [
            'month' => $monthKey,
            'direction' => $direction,
            'category_id' => $categoryId,
            'search' => $search,
            'selected_date' => $selectedDate,
            'first_weekday_iso' => $firstWeekdayIso,
            'calendar_days' => array_values($calendarDays),
            'groups' => $grouped,
            'category_breakdown' => $categoryBreakdown,
            'total_in' => (int) $items->where('direction', 'in')->sum('amount'),
            'total_out' => $filteredOutTotal,
            'total_count' => $items->count(),
        ];
    }
}
