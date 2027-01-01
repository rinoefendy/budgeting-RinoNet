<?php

namespace App\Usecase\Budgeting;

use App\Constants\DatabaseConst;
use App\Usecase\Usecase;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ExpenseUsecase extends Usecase
{
    public function getMonthlyList(string $monthKey, ?int $categoryId = null, ?string $periodKey = null, ?string $search = null): array
    {
        if ($periodKey && in_array($periodKey, BudgetingHelper::PERIODS, true)) {
            [$start, $end] = BudgetingHelper::periodDateRange($monthKey, $periodKey);
        } else {
            $base = Carbon::createFromFormat('Y-m-d', $monthKey.'-01');
            $start = $base->copy()->startOfMonth()->toDateString();
            $end = $base->copy()->endOfMonth()->toDateString();
        }

        $query = DB::table(DatabaseConst::EXPENSES().' as e')
            ->join(DatabaseConst::BUDGET_CATEGORIES().' as c', 'c.id', '=', 'e.category_id')
            ->whereBetween('e.expense_date', [$start, $end])
            ->when($categoryId, fn ($q) => $q->where('e.category_id', $categoryId))
            ->when($search, function ($q, $kw) {
                $q->where(function ($sub) use ($kw) {
                    $sub->where('e.name', 'ilike', '%'.$kw.'%')
                        ->orWhere('c.name', 'ilike', '%'.$kw.'%');
                });
            })
            ->select('e.*', 'c.name as category_name', 'c.type as category_type', 'c.is_profit_withdrawal')
            ->orderByDesc('e.expense_date')
            ->orderByDesc('e.id');

        $items = $query->get();

        return [
            'expenses' => $items,
            'total_amount' => (int) $items->sum('amount'),
            'count' => $items->count(),
            'range' => [$start, $end],
        ];
    }

    public function getPeriodCategoryExpenses(string $monthKey, string $periodKey, int $categoryId): array
    {
        [$start, $end] = BudgetingHelper::periodDateRange($monthKey, $periodKey);

        $category = DB::table(DatabaseConst::BUDGET_CATEGORIES())->where('id', $categoryId)->first();
        $budgetAmount = (int) DB::table(DatabaseConst::BUDGET_ALLOCATIONS())
            ->where('category_id', $categoryId)
            ->where('period_key', $periodKey)
            ->value('amount');

        $items = DB::table(DatabaseConst::EXPENSES())
            ->where('category_id', $categoryId)
            ->whereBetween('expense_date', [$start, $end])
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->get();

        return [
            'category' => $category,
            'period_key' => $periodKey,
            'month' => $monthKey,
            'budget_amount' => $budgetAmount,
            'total_spent' => (int) $items->sum('amount'),
            'items' => $items,
        ];
    }

    public function create(array $input): int
    {
        $amount = BudgetingHelper::parseRupiah($input['amount']);
        $category = DB::table(DatabaseConst::BUDGET_CATEGORIES())->where('id', (int) $input['category_id'])->firstOrFail();
        $now = now();

        $id = DB::table(DatabaseConst::EXPENSES())->insertGetId([
            'expense_date' => $input['expense_date'],
            'name' => trim($input['name']),
            'category_id' => $category->id,
            'amount' => $amount,
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        BudgetingHelper::logActivity(
            'Catat Pengeluaran',
            sprintf('%s | %s (%s) sebesar %s', $input['expense_date'], trim($input['name']), $category->name, BudgetingHelper::formatRupiah($amount))
        );
        BudgetingHelper::syncCurrentPeriodNotifications();

        return $id;
    }

    public function update(int $id, array $input): void
    {
        $existing = DB::table(DatabaseConst::EXPENSES())->where('id', $id)->first();
        if (! $existing) {
            abort(404, 'Data pengeluaran tidak ditemukan.');
        }

        $amount = BudgetingHelper::parseRupiah($input['amount']);
        $category = DB::table(DatabaseConst::BUDGET_CATEGORIES())->where('id', (int) $input['category_id'])->firstOrFail();

        DB::table(DatabaseConst::EXPENSES())->where('id', $id)->update([
            'expense_date' => $input['expense_date'],
            'name' => trim($input['name']),
            'category_id' => $category->id,
            'amount' => $amount,
            'updated_by' => Auth::id(),
            'updated_at' => now(),
        ]);

        BudgetingHelper::logActivity(
            'Ubah Pengeluaran',
            sprintf('#%d %s | %s (%s) menjadi %s', $id, $input['expense_date'], trim($input['name']), $category->name, BudgetingHelper::formatRupiah($amount))
        );
        BudgetingHelper::syncCurrentPeriodNotifications();
    }

    public function delete(int $id): void
    {
        $existing = DB::table(DatabaseConst::EXPENSES().' as e')
            ->join(DatabaseConst::BUDGET_CATEGORIES().' as c', 'c.id', '=', 'e.category_id')
            ->where('e.id', $id)
            ->select('e.*', 'c.name as category_name')
            ->first();

        if (! $existing) {
            abort(404, 'Data pengeluaran tidak ditemukan.');
        }

        DB::table(DatabaseConst::EXPENSES())->where('id', $id)->delete();

        BudgetingHelper::logActivity(
            'Hapus Pengeluaran',
            sprintf('#%d %s | %s (%s) sebesar %s', $id, $existing->expense_date, $existing->name, $existing->category_name, BudgetingHelper::formatRupiah((int) $existing->amount))
        );
        BudgetingHelper::syncCurrentPeriodNotifications();
    }
}
