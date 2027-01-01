<?php

namespace App\Usecase\Budgeting;

use App\Constants\DatabaseConst;
use App\Usecase\Usecase;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class BudgetUsecase extends Usecase
{
    public function getCategoriesWithAllocations(): array
    {
        $categories = DB::table(DatabaseConst::BUDGET_CATEGORIES())
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $allocations = DB::table(DatabaseConst::BUDGET_ALLOCATIONS())->get();
        $allocMap = [];
        foreach ($allocations as $a) {
            $allocMap[$a->category_id][$a->period_key] = (int) $a->amount;
        }

        $expenseCounts = DB::table(DatabaseConst::EXPENSES())
            ->select('category_id', DB::raw('COUNT(*) as total'))
            ->groupBy('category_id')
            ->pluck('total', 'category_id');

        $result = [];
        foreach ($categories as $cat) {
            $result[] = (object) [
                'id' => $cat->id,
                'name' => $cat->name,
                'type' => $cat->type,
                'is_profit_withdrawal' => (bool) $cat->is_profit_withdrawal,
                'sort_order' => $cat->sort_order,
                'expense_count' => (int) ($expenseCounts[$cat->id] ?? 0),
                'amounts' => [
                    '1-10' => $allocMap[$cat->id]['1-10'] ?? 0,
                    '11-20' => $allocMap[$cat->id]['11-20'] ?? 0,
                    '21-end' => $allocMap[$cat->id]['21-end'] ?? 0,
                ],
            ];
        }

        return $result;
    }

    public function getMonthlyBudgetTables(string $monthKey): array
    {
        $prevMonthKey = Carbon::createFromFormat('Y-m-d', $monthKey.'-01')->subMonth()->format('Y-m');
        $categories = $this->getCategoriesWithAllocations();

        $periods = [];
        foreach (BudgetingHelper::PERIODS as $periodKey) {
            [$curStart, $curEnd] = BudgetingHelper::periodDateRange($monthKey, $periodKey);
            [$prevStart, $prevEnd] = BudgetingHelper::periodDateRange($prevMonthKey, $periodKey);

            $curSpentMap = DB::table(DatabaseConst::EXPENSES())
                ->whereBetween('expense_date', [$curStart, $curEnd])
                ->select('category_id', DB::raw('SUM(amount) as total'))
                ->groupBy('category_id')
                ->pluck('total', 'category_id');

            $prevSpentMap = DB::table(DatabaseConst::EXPENSES())
                ->whereBetween('expense_date', [$prevStart, $prevEnd])
                ->select('category_id', DB::raw('SUM(amount) as total'))
                ->groupBy('category_id')
                ->pluck('total', 'category_id');

            $rows = [];
            $sumPrev = 0;
            $sumBudget = 0;
            $sumActual = 0;

            foreach ($categories as $cat) {
                $prevActual = (int) ($prevSpentMap[$cat->id] ?? 0);
                $budget = (int) $cat->amounts[$periodKey];
                $actual = (int) ($curSpentMap[$cat->id] ?? 0);
                $remaining = $budget - $actual;

                if ($budget > 0) {
                    $percent = round(($actual / $budget) * 100, 1);
                } elseif ($actual > 0) {
                    $percent = 100.1;
                } else {
                    $percent = 0.0;
                }

                // Green < 80%, Yellow 80-100%, Red > 100%, Neutral if 0/0
                if ($budget === 0 && $actual === 0) {
                    $status = 'neutral';
                } elseif ($percent > 100) {
                    $status = 'danger';
                } elseif ($percent >= 80) {
                    $status = 'warning';
                } else {
                    $status = 'safe';
                }

                $sumPrev += $prevActual;
                $sumBudget += $budget;
                $sumActual += $actual;

                $rows[] = (object) [
                    'category_id' => $cat->id,
                    'category_name' => $cat->name,
                    'category_type' => $cat->type,
                    'is_profit_withdrawal' => $cat->is_profit_withdrawal,
                    'prev_actual' => $prevActual,
                    'budget' => $budget,
                    'actual' => $actual,
                    'remaining' => $remaining,
                    'percent' => $percent,
                    'status' => $status,
                ];
            }

            $periods[$periodKey] = [
                'key' => $periodKey,
                'label' => BudgetingHelper::periodLabel($periodKey),
                'rows' => $rows,
                'totals' => [
                    'prev_actual' => $sumPrev,
                    'budget' => $sumBudget,
                    'actual' => $sumActual,
                    'remaining' => $sumBudget - $sumActual,
                ],
            ];
        }

        return [
            'month' => $monthKey,
            'prev_month' => $prevMonthKey,
            'categories' => $categories,
            'periods' => $periods,
        ];
    }

    public function saveAllocations(array $allocationsInput): void
    {
        $now = now();
        $rows = [];
        foreach ($allocationsInput as $categoryId => $periods) {
            foreach (BudgetingHelper::PERIODS as $p) {
                $rows[] = [
                    'category_id' => (int) $categoryId,
                    'period_key' => $p,
                    'amount' => max(0, BudgetingHelper::parseRupiah($periods[$p] ?? 0)),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        DB::transaction(function () use ($rows) {
            if (! empty($rows)) {
                DB::table(DatabaseConst::BUDGET_ALLOCATIONS())->upsert(
                    $rows,
                    ['category_id', 'period_key'],
                    ['amount', 'updated_at']
                );
            }
        });

        BudgetingHelper::logActivity('Atur Anggaran', 'Memperbarui nominal anggaran 3 periode untuk '.count($allocationsInput).' kategori.');
        BudgetingHelper::syncCurrentPeriodNotifications();
    }

    public function createCategory(string $name, string $type): int
    {
        $cleanName = trim($name);
        $cleanType = $type === 'Insidental' ? 'Insidental' : 'Rutin';
        $now = now();
        $maxSort = (int) DB::table(DatabaseConst::BUDGET_CATEGORIES())->max('sort_order');

        $id = DB::transaction(function () use ($cleanName, $cleanType, $maxSort, $now) {
            $catId = DB::table(DatabaseConst::BUDGET_CATEGORIES())->insertGetId([
                'name' => $cleanName,
                'type' => $cleanType,
                'is_profit_withdrawal' => strcasecmp($cleanName, 'Penarikan Profit') === 0,
                'sort_order' => $maxSort + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach (BudgetingHelper::PERIODS as $p) {
                DB::table(DatabaseConst::BUDGET_ALLOCATIONS())->insert([
                    'category_id' => $catId,
                    'period_key' => $p,
                    'amount' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            return $catId;
        });

        BudgetingHelper::logActivity('Tambah Kategori Anggaran', "Kategori baru: {$cleanName} ({$cleanType})");

        return $id;
    }

    public function updateCategory(int $id, string $name, string $type): void
    {
        $existing = DB::table(DatabaseConst::BUDGET_CATEGORIES())->where('id', $id)->first();
        if (! $existing) {
            abort(404, 'Kategori tidak ditemukan.');
        }

        $cleanName = trim($name);
        $cleanType = $type === 'Insidental' ? 'Insidental' : 'Rutin';

        DB::table(DatabaseConst::BUDGET_CATEGORIES())->where('id', $id)->update([
            'name' => $cleanName,
            'type' => $cleanType,
            'is_profit_withdrawal' => strcasecmp($cleanName, 'Penarikan Profit') === 0,
            'updated_at' => now(),
        ]);

        BudgetingHelper::logActivity('Ubah Kategori Anggaran', "Kategori #{$id}: {$existing->name} -> {$cleanName} ({$cleanType})");
    }

    public function deleteCategory(int $id, ?int $reassignToCategoryId = null): void
    {
        $existing = DB::table(DatabaseConst::BUDGET_CATEGORIES())->where('id', $id)->first();
        if (! $existing) {
            abort(404, 'Kategori tidak ditemukan.');
        }

        $usedCount = DB::table(DatabaseConst::EXPENSES())->where('category_id', $id)->count();
        if ($usedCount > 0) {
            if (! $reassignToCategoryId || $reassignToCategoryId === $id) {
                throw new \InvalidArgumentException("Kategori \"{$existing->name}\" sudah dipakai oleh {$usedCount} transaksi. Pilih kategori tujuan pengalihan terlebih dahulu.");
            }
            $target = DB::table(DatabaseConst::BUDGET_CATEGORIES())->where('id', $reassignToCategoryId)->first();
            if (! $target) {
                throw new \InvalidArgumentException('Kategori tujuan pengalihan tidak valid.');
            }
        }

        DB::transaction(function () use ($id, $usedCount, $reassignToCategoryId) {
            if ($usedCount > 0 && $reassignToCategoryId) {
                DB::table(DatabaseConst::EXPENSES())
                    ->where('category_id', $id)
                    ->update(['category_id' => $reassignToCategoryId, 'updated_at' => now()]);
            }
            DB::table(DatabaseConst::BUDGET_CATEGORIES())->where('id', $id)->delete();
        });

        $note = $usedCount > 0
            ? "Menghapus kategori \"{$existing->name}\" dan mengalihkan {$usedCount} transaksi ke kategori #{$reassignToCategoryId}."
            : "Menghapus kategori \"{$existing->name}\".";
        BudgetingHelper::logActivity('Hapus Kategori Anggaran', $note);
        BudgetingHelper::syncCurrentPeriodNotifications();
    }
}
