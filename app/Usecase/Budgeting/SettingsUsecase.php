<?php

namespace App\Usecase\Budgeting;

use App\Constants\DatabaseConst;
use App\Usecase\Usecase;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SettingsUsecase extends Usecase
{
    /**
     * Build full JSON state payload compatible with legacy backup format.
     */
    public function exportStatePayload(): array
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

        $budgets = [];
        $catNameById = [];
        foreach ($categories as $c) {
            $catNameById[$c->id] = $c->name;
            $budgets[$c->name] = [
                'type' => $c->type,
                'amounts' => [
                    '1-10' => $allocMap[$c->id]['1-10'] ?? 0,
                    '11-20' => $allocMap[$c->id]['11-20'] ?? 0,
                    '21-end' => $allocMap[$c->id]['21-end'] ?? 0,
                ],
            ];
        }

        $dailyReports = DB::table(DatabaseConst::DAILY_REPORTS())
            ->orderBy('report_date')
            ->get()
            ->map(fn ($r) => [
                'date' => $r->report_date,
                'balances' => [
                    'tripay' => (int) $r->saldo_tripay,
                    'bsi' => (int) $r->saldo_bsi,
                    'bca' => (int) $r->saldo_bca,
                    'mandiri' => (int) $r->saldo_mandiri,
                    'bri' => (int) $r->saldo_bri,
                    'emoney' => (int) $r->saldo_emoney,
                ],
                'billingIncome' => (int) $r->billing_income,
                'totalIncome' => (int) $r->manual_income,
                'totalBalance' => (int) $r->total_balance,
                'balanceDifference' => (int) $r->balance_difference,
            ])
            ->values()
            ->all();

        $expenses = DB::table(DatabaseConst::EXPENSES())
            ->orderBy('expense_date')
            ->orderBy('id')
            ->get()
            ->map(fn ($e) => [
                'id' => $e->legacy_id ?? $e->id,
                'date' => $e->expense_date,
                'name' => $e->name,
                'category' => $catNameById[$e->category_id] ?? 'Lain-lain',
                'amount' => (int) $e->amount,
            ])
            ->values()
            ->all();

        $notifications = DB::table(DatabaseConst::BUDGET_NOTIFICATIONS())
            ->orderByDesc('notified_at')
            ->get()
            ->map(fn ($n) => [
                'id' => $n->notification_key,
                'read' => (bool) $n->is_read,
                'type' => $n->level,
                'message' => $n->message,
                'timestamp' => Carbon::parse($n->notified_at)->toIso8601String(),
                'budgetMeta' => [
                    'year' => (int) $n->year,
                    'month' => ((int) $n->month) - 1,
                    'category' => $catNameById[$n->category_id] ?? '',
                    'periodKey' => $n->period_key,
                ],
            ])
            ->values()
            ->all();

        $logs = DB::table(DatabaseConst::ACTIVITY_LOGS())
            ->orderByDesc('logged_at')
            ->get()
            ->map(fn ($l) => [
                'id' => $l->legacy_id ?? ('log_'.$l->id),
                'action' => $l->action,
                'details' => $l->details,
                'timestamp' => Carbon::parse($l->logged_at)->toIso8601String(),
            ])
            ->values()
            ->all();

        BudgetingHelper::logActivity('Data di-backup', 'Seluruh data aplikasi telah diunduh sebagai JSON.');

        return [
            'schemaVersion' => 2,
            'exportedAt' => now()->toIso8601String(),
            'dailyReports' => $dailyReports,
            'expenses' => $expenses,
            'budgets' => $budgets,
            'notifications' => $notifications,
            'activityLog' => array_slice($logs, 0, 200),
            'activityAuditLog' => $logs,
        ];
    }

    /**
     * Restore full JSON state safely: auto-snapshot first, validate, then atomic DB transaction.
     */
    public function restoreStatePayload(array $state): array
    {
        // Support legacy wrapped backup format ({ rinonetBackup: true, data: { budgets, dailyReports, expenses } })
        if (isset($state['data']) && is_array($state['data']) && isset($state['data']['budgets'])) {
            $state = $state['data'];
        }

        if (! isset($state['budgets']) || ! is_array($state['budgets']) || ! isset($state['dailyReports']) || ! is_array($state['dailyReports']) || ! isset($state['expenses']) || ! is_array($state['expenses'])) {
            throw new \InvalidArgumentException('Format file JSON tidak valid. Wajib memiliki kunci budgets, dailyReports, dan expenses.');
        }

        // Save automatic pre-restore snapshot to private storage
        $snapshot = $this->exportStatePayload();
        $snapshotFile = 'backups/pre-restore-'.now()->format('Ymd-His').'.json';
        Storage::disk('local')->put($snapshotFile, json_encode($snapshot, JSON_UNESCAPED_UNICODE));

        $counts = ['categories' => 0, 'dailyReports' => 0, 'expenses' => 0];

        DB::transaction(function () use ($state, &$counts) {
            $now = now();

            // Overwrite all budgeting data (keep users & sidebar untouched)
            DB::table(DatabaseConst::BUDGET_NOTIFICATIONS())->delete();
            DB::table(DatabaseConst::EXPENSES())->delete();
            DB::table(DatabaseConst::BUDGET_ALLOCATIONS())->delete();
            DB::table(DatabaseConst::BUDGET_CATEGORIES())->delete();
            DB::table(DatabaseConst::DAILY_REPORTS())->delete();

            $categoryMap = [];
            $sort = 1;
            foreach ($state['budgets'] as $name => $meta) {
                $cleanName = trim((string) $name);
                if ($cleanName === '') {
                    continue;
                }
                $type = (($meta['type'] ?? 'Rutin') === 'Insidental') ? 'Insidental' : 'Rutin';
                $catId = DB::table(DatabaseConst::BUDGET_CATEGORIES())->insertGetId([
                    'name' => $cleanName,
                    'type' => $type,
                    'is_profit_withdrawal' => strcasecmp($cleanName, 'Penarikan Profit') === 0,
                    'sort_order' => $sort++,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $categoryMap[$cleanName] = $catId;
                $counts['categories']++;

                $amounts = $meta['amounts'] ?? [];
                foreach (BudgetingHelper::PERIODS as $p) {
                    DB::table(DatabaseConst::BUDGET_ALLOCATIONS())->insert([
                        'category_id' => $catId,
                        'period_key' => $p,
                        'amount' => max(0, BudgetingHelper::parseRupiah($amounts[$p] ?? 0)),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            $drRows = [];
            foreach ($state['dailyReports'] as $r) {
                if (empty($r['date'])) {
                    continue;
                }
                $b = $r['balances'] ?? [];
                $tripay = BudgetingHelper::parseRupiah($b['tripay'] ?? 0);
                $bsi = BudgetingHelper::parseRupiah($b['bsi'] ?? 0);
                $bca = BudgetingHelper::parseRupiah($b['bca'] ?? 0);
                $mandiri = BudgetingHelper::parseRupiah($b['mandiri'] ?? 0);
                $bri = BudgetingHelper::parseRupiah($b['bri'] ?? 0);
                $emoney = BudgetingHelper::parseRupiah($b['emoney'] ?? 0);
                $totalBalance = $tripay + $bsi + $bca + $mandiri + $bri + $emoney;
                $manualIncome = BudgetingHelper::parseRupiah($r['totalIncome'] ?? 0);
                $billingIncome = isset($r['billingIncome'])
                    ? BudgetingHelper::parseRupiah($r['billingIncome'])
                    : (isset($r['balanceDifference']) ? $totalBalance - BudgetingHelper::parseRupiah($r['balanceDifference']) : 0);

                $drRows[$r['date']] = [
                    'report_date' => $r['date'],
                    'saldo_tripay' => $tripay,
                    'saldo_bsi' => $bsi,
                    'saldo_bca' => $bca,
                    'saldo_mandiri' => $mandiri,
                    'saldo_bri' => $bri,
                    'saldo_emoney' => $emoney,
                    'billing_income' => $billingIncome,
                    'manual_income' => $manualIncome,
                    'total_balance' => $totalBalance,
                    'balance_difference' => $totalBalance - $billingIncome,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            foreach (array_chunk(array_values($drRows), 200) as $chunk) {
                DB::table(DatabaseConst::DAILY_REPORTS())->insert($chunk);
            }
            $counts['dailyReports'] = count($drRows);

            $expRows = [];
            foreach ($state['expenses'] as $e) {
                if (empty($e['date'])) {
                    continue;
                }
                $catName = trim((string) ($e['category'] ?? 'Lain-lain'));
                if (! isset($categoryMap[$catName])) {
                    $catId = DB::table(DatabaseConst::BUDGET_CATEGORIES())->insertGetId([
                        'name' => $catName,
                        'type' => 'Insidental',
                        'is_profit_withdrawal' => strcasecmp($catName, 'Penarikan Profit') === 0,
                        'sort_order' => $sort++,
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
                    $categoryMap[$catName] = $catId;
                }

                $expRows[] = [
                    'expense_date' => $e['date'],
                    'name' => mb_substr((string) ($e['name'] ?? '-'), 0, 255),
                    'category_id' => $categoryMap[$catName],
                    'amount' => BudgetingHelper::parseRupiah($e['amount'] ?? 0),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            foreach (array_chunk($expRows, 300) as $chunk) {
                DB::table(DatabaseConst::EXPENSES())->insert($chunk);
            }
            $counts['expenses'] = count($expRows);
        });

        BudgetingHelper::logActivity(
            'Restore Data JSON',
            sprintf('Restore berhasil (%d kategori, %d laporan kas, %d pengeluaran). Snapshot tersimpan: %s', $counts['categories'], $counts['dailyReports'], $counts['expenses'], $snapshotFile)
        );
        BudgetingHelper::syncCurrentPeriodNotifications();

        return $counts;
    }

    public function getActivityLogs(?string $search = null, int $perPage = 30)
    {
        return DB::table(DatabaseConst::ACTIVITY_LOGS().' as l')
            ->leftJoin(DatabaseConst::USER().' as u', 'u.id', '=', 'l.user_id')
            ->when($search, function ($q, $kw) {
                $q->where(function ($sub) use ($kw) {
                    $sub->where('l.action', 'ilike', '%'.$kw.'%')
                        ->orWhere('l.details', 'ilike', '%'.$kw.'%');
                });
            })
            ->select('l.*', 'u.name as user_name')
            ->orderByDesc('l.logged_at')
            ->orderByDesc('l.id')
            ->paginate($perPage, ['*'], 'log_page')
            ->withQueryString();
    }

    public function getCashMutations(string $monthKey): array
    {
        $base = Carbon::createFromFormat('Y-m-d', $monthKey.'-01');
        $start = $base->copy()->startOfMonth()->toDateString();
        $end = $base->copy()->endOfMonth()->toDateString();

        $incomes = DB::table(DatabaseConst::DAILY_REPORTS())
            ->whereBetween('report_date', [$start, $end])
            ->where('manual_income', '>', 0)
            ->select('report_date as date', 'manual_income as amount')
            ->get()
            ->map(fn ($r) => (object) [
                'date' => $r->date,
                'direction' => 'in',
                'title' => 'Pemasukan Harian (Manual)',
                'category' => 'Kas Masuk',
                'amount' => (int) $r->amount,
            ]);

        $expenses = DB::table(DatabaseConst::EXPENSES().' as e')
            ->join(DatabaseConst::BUDGET_CATEGORIES().' as c', 'c.id', '=', 'e.category_id')
            ->whereBetween('e.expense_date', [$start, $end])
            ->select('e.expense_date as date', 'e.name as title', 'c.name as category', 'e.amount')
            ->get()
            ->map(fn ($e) => (object) [
                'date' => $e->date,
                'direction' => 'out',
                'title' => $e->title,
                'category' => $e->category,
                'amount' => (int) $e->amount,
            ]);

        $merged = $incomes->concat($expenses)
            ->sortByDesc('date')
            ->values();

        return [
            'mutations' => $merged,
            'total_in' => (int) $incomes->sum('amount'),
            'total_out' => (int) $expenses->sum('amount'),
        ];
    }

    public function getNotifications(): array
    {
        $items = DB::table(DatabaseConst::BUDGET_NOTIFICATIONS().' as n')
            ->join(DatabaseConst::BUDGET_CATEGORIES().' as c', 'c.id', '=', 'n.category_id')
            ->where('n.notified_at', '>=', now()->subDays(14))
            ->select('n.*', 'c.name as category_name')
            ->orderByDesc('n.notified_at')
            ->limit(30)
            ->get();

        return [
            'items' => $items,
            'unread_count' => $items->where('is_read', false)->count(),
        ];
    }

    public function markNotificationRead(int $id): void
    {
        DB::table(DatabaseConst::BUDGET_NOTIFICATIONS())
            ->where('id', $id)
            ->update(['is_read' => true, 'updated_at' => now()]);
        BudgetingHelper::clearHeaderCache();
    }

    public function markAllNotificationsRead(): void
    {
        DB::table(DatabaseConst::BUDGET_NOTIFICATIONS())
            ->where('is_read', false)
            ->update(['is_read' => true, 'updated_at' => now()]);
        BudgetingHelper::clearHeaderCache();
    }
}
