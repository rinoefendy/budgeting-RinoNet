<?php

namespace App\Console\Commands;

use App\Constants\DatabaseConst;
use App\Constants\UserConst;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ImportLegacyBudgetingState extends Command
{
    protected $signature = 'budgeting:import-legacy {--force : Re-import even if budgeting tables already contain rows}';

    protected $description = 'Seed default users/menus and import historical JSONB data from app_state into relational PostgreSQL tables';

    public const DEFAULT_CATEGORIES = [
        'Gaji Karyawan' => 'Rutin',
        'Gaji Direksi' => 'Rutin',
        'Payment' => 'Rutin',
        'Pengeluaran tak Terduga' => 'Insidental',
        'Investor' => 'Rutin',
        'ISP' => 'Rutin',
        'Insentif' => 'Rutin',
        'Sharing Profit' => 'Rutin',
        'Berlangganan' => 'Rutin',
        'Operasional' => 'Rutin',
        'Peralatan & Aset' => 'Insidental',
        'Infrastruktur' => 'Insidental',
        'Kantor' => 'Rutin',
        'Penarikan Profit' => 'Insidental',
        'Lain-lain' => 'Insidental',
    ];

    public function handle(): int
    {
        $this->seedUsersAndSidebar();

        $existingReports = DB::table(DatabaseConst::DAILY_REPORTS())->count();
        $existingExpenses = DB::table(DatabaseConst::EXPENSES())->count();

        if (($existingReports > 0 || $existingExpenses > 0) && ! $this->option('force')) {
            $this->info("Tables already populated ({$existingReports} daily reports, {$existingExpenses} expenses). Use --force to re-sync.");

            return self::SUCCESS;
        }

        $stateRow = DB::table(DatabaseConst::APP_STATE())->where('id', 'main')->first();
        if (! $stateRow) {
            $this->warn('No app_state row found. Seeding default categories only.');
            $this->seedDefaultCategoriesOnly();

            return self::SUCCESS;
        }

        $state = json_decode($stateRow->data, true);
        if (! is_array($state)) {
            $this->error('app_state.data is not valid JSON.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($state) {
            $now = now();
            $categoryMap = [];

            // 1. Import budget categories & 3-period allocations
            $budgets = $state['budgets'] ?? [];
            $sort = 1;
            foreach ($budgets as $name => $meta) {
                $cleanName = trim((string) $name);
                if ($cleanName === '') {
                    continue;
                }
                $type = ($meta['type'] ?? 'Rutin') === 'Insidental' ? 'Insidental' : 'Rutin';
                $isProfit = strcasecmp($cleanName, 'Penarikan Profit') === 0;

                $catId = DB::table(DatabaseConst::BUDGET_CATEGORIES())->where('name', $cleanName)->value('id');
                if (! $catId) {
                    $catId = DB::table(DatabaseConst::BUDGET_CATEGORIES())->insertGetId([
                        'name' => $cleanName,
                        'type' => $type,
                        'is_profit_withdrawal' => $isProfit,
                        'sort_order' => $sort++,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                } else {
                    DB::table(DatabaseConst::BUDGET_CATEGORIES())->where('id', $catId)->update([
                        'type' => $type,
                        'is_profit_withdrawal' => $isProfit,
                        'updated_at' => $now,
                    ]);
                }
                $categoryMap[$cleanName] = $catId;

                $amounts = $meta['amounts'] ?? [];
                foreach (['1-10', '11-20', '21-end'] as $period) {
                    $amt = (int) round((float) ($amounts[$period] ?? 0));
                    DB::table(DatabaseConst::BUDGET_ALLOCATIONS())->upsert(
                        [[
                            'category_id' => $catId,
                            'period_key' => $period,
                            'amount' => $amt,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]],
                        ['category_id', 'period_key'],
                        ['amount', 'updated_at']
                    );
                }
            }

            // 2. Import daily reports (upsert by report_date)
            $dailyReports = $state['dailyReports'] ?? [];
            $drBatch = [];
            foreach ($dailyReports as $r) {
                if (empty($r['date'])) {
                    continue;
                }
                $b = $r['balances'] ?? [];
                $tripay = (int) round((float) ($b['tripay'] ?? 0));
                $bsi = (int) round((float) ($b['bsi'] ?? 0));
                $bca = (int) round((float) ($b['bca'] ?? 0));
                $mandiri = (int) round((float) ($b['mandiri'] ?? 0));
                $bri = (int) round((float) ($b['bri'] ?? 0));
                $emoney = (int) round((float) ($b['emoney'] ?? 0));
                $totalBalance = $tripay + $bsi + $bca + $mandiri + $bri + $emoney;

                $manualIncome = (int) round((float) ($r['totalIncome'] ?? 0));
                $billingIncome = isset($r['billingIncome'])
                    ? (int) round((float) $r['billingIncome'])
                    : (isset($r['balanceDifference']) ? $totalBalance - (int) round((float) $r['balanceDifference']) : 0);
                $diff = $totalBalance - $billingIncome;

                $drBatch[$r['date']] = [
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
                    'balance_difference' => $diff,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            foreach (array_chunk(array_values($drBatch), 200) as $chunk) {
                DB::table(DatabaseConst::DAILY_REPORTS())->upsert(
                    $chunk,
                    ['report_date'],
                    ['saldo_tripay', 'saldo_bsi', 'saldo_bca', 'saldo_mandiri', 'saldo_bri', 'saldo_emoney', 'billing_income', 'manual_income', 'total_balance', 'balance_difference', 'updated_at']
                );
            }

            // 3. Import expenses (ensure every referenced category exists)
            $expenses = $state['expenses'] ?? [];
            $expBatch = [];
            $seenLegacyIds = [];
            foreach ($expenses as $idx => $e) {
                if (empty($e['date'])) {
                    continue;
                }
                $catName = trim((string) ($e['category'] ?? 'Lain-lain'));
                if ($catName === '') {
                    $catName = 'Lain-lain';
                }
                if (! isset($categoryMap[$catName])) {
                    $catId = DB::table(DatabaseConst::BUDGET_CATEGORIES())->where('name', $catName)->value('id');
                    if (! $catId) {
                        $catId = DB::table(DatabaseConst::BUDGET_CATEGORIES())->insertGetId([
                            'name' => $catName,
                            'type' => 'Insidental',
                            'is_profit_withdrawal' => strcasecmp($catName, 'Penarikan Profit') === 0,
                            'sort_order' => $sort++,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                        foreach (['1-10', '11-20', '21-end'] as $period) {
                            DB::table(DatabaseConst::BUDGET_ALLOCATIONS())->insertOrIgnore([
                                'category_id' => $catId,
                                'period_key' => $period,
                                'amount' => 0,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ]);
                        }
                    }
                    $categoryMap[$catName] = $catId;
                }

                $legacyId = isset($e['id']) && is_numeric($e['id']) ? (int) $e['id'] : null;
                if ($legacyId !== null && isset($seenLegacyIds[$legacyId])) {
                    $legacyId = $legacyId + $idx + 1;
                }
                if ($legacyId !== null) {
                    $seenLegacyIds[$legacyId] = true;
                }

                $expBatch[] = [
                    'legacy_id' => $legacyId,
                    'expense_date' => $e['date'],
                    'name' => mb_substr((string) ($e['name'] ?? '-'), 0, 255),
                    'category_id' => $categoryMap[$catName],
                    'amount' => (int) round((float) ($e['amount'] ?? 0)),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            foreach (array_chunk($expBatch, 300) as $chunk) {
                DB::table(DatabaseConst::EXPENSES())->upsert(
                    $chunk,
                    ['legacy_id'],
                    ['expense_date', 'name', 'category_id', 'amount', 'updated_at']
                );
            }

            // 4. Import notifications
            foreach ($state['notifications'] ?? [] as $n) {
                $meta = $n['budgetMeta'] ?? null;
                $catName = $meta['category'] ?? null;
                if (! $catName || ! isset($categoryMap[$catName])) {
                    continue;
                }
                $key = (string) ($n['id'] ?? ('legacy-'.md5(json_encode($n))));
                $ts = ! empty($n['timestamp']) ? Carbon::parse($n['timestamp'])->timezone(config('app.timezone', 'Asia/Jakarta')) : $now;
                DB::table(DatabaseConst::BUDGET_NOTIFICATIONS())->upsert(
                    [[
                        'notification_key' => mb_substr($key, 0, 180),
                        'year' => (int) ($meta['year'] ?? $ts->year),
                        'month' => ((int) ($meta['month'] ?? ($ts->month - 1))) + 1, // legacy JS month is 0-indexed
                        'period_key' => (string) ($meta['periodKey'] ?? '1-10'),
                        'category_id' => $categoryMap[$catName],
                        'level' => ($n['type'] ?? 'warning') === 'critical' ? 'critical' : 'warning',
                        'message' => (string) ($n['message'] ?? ''),
                        'usage_percent' => ($n['type'] ?? 'warning') === 'critical' ? 100 : 80,
                        'is_read' => ! empty($n['read']),
                        'notified_at' => $ts,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]],
                    ['notification_key'],
                    ['message', 'is_read', 'updated_at']
                );
            }

            // 5. Import activityAuditLog (fallback to activityLog)
            $auditLogs = ! empty($state['activityAuditLog']) ? $state['activityAuditLog'] : ($state['activityLog'] ?? []);
            $logBatch = [];
            foreach ($auditLogs as $idx => $l) {
                $ts = ! empty($l['timestamp']) ? Carbon::parse($l['timestamp'])->timezone(config('app.timezone', 'Asia/Jakarta')) : $now;
                $legacyId = ! empty($l['id']) ? (string) $l['id'] : ('log_'.md5(($l['timestamp'] ?? '').'|'.($l['action'] ?? '').'|'.$idx));
                $logBatch[$legacyId] = [
                    'legacy_id' => mb_substr($legacyId, 0, 100),
                    'action' => mb_substr((string) ($l['action'] ?? 'Aktivitas'), 0, 120),
                    'details' => (string) ($l['details'] ?? ''),
                    'logged_at' => $ts,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            foreach (array_chunk(array_values($logBatch), 300) as $chunk) {
                DB::table(DatabaseConst::ACTIVITY_LOGS())->upsert(
                    $chunk,
                    ['legacy_id'],
                    ['action', 'details', 'logged_at', 'updated_at']
                );
            }
        });

        $this->info('Legacy import complete: '
            .DB::table(DatabaseConst::BUDGET_CATEGORIES())->count().' categories, '
            .DB::table(DatabaseConst::DAILY_REPORTS())->count().' daily reports, '
            .DB::table(DatabaseConst::EXPENSES())->count().' expenses, '
            .DB::table(DatabaseConst::ACTIVITY_LOGS())->count().' activity logs.');

        return self::SUCCESS;
    }

    private function seedDefaultCategoriesOnly(): void
    {
        $now = now();
        $sort = 1;
        foreach (self::DEFAULT_CATEGORIES as $name => $type) {
            $catId = DB::table(DatabaseConst::BUDGET_CATEGORIES())->where('name', $name)->value('id');
            if (! $catId) {
                $catId = DB::table(DatabaseConst::BUDGET_CATEGORIES())->insertGetId([
                    'name' => $name,
                    'type' => $type,
                    'is_profit_withdrawal' => strcasecmp($name, 'Penarikan Profit') === 0,
                    'sort_order' => $sort++,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                foreach (['1-10', '11-20', '21-end'] as $period) {
                    DB::table(DatabaseConst::BUDGET_ALLOCATIONS())->insertOrIgnore([
                        'category_id' => $catId,
                        'period_key' => $period,
                        'amount' => 0,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    private function seedUsersAndSidebar(): void
    {
        $now = now();

        if (DB::table(DatabaseConst::USER())->count() === 0) {
            $saName = (string) env('SUPERADMIN_NAME', 'RinoEfendy');
            $saEmail = (string) env('SUPERADMIN_EMAIL', 'rinoefendy65@gmail.com');
            $saPass = (string) env('SUPERADMIN_PASSWORD', 'changeme123');

            DB::table(DatabaseConst::USER())->insert([
                'name' => $saName,
                'email' => $saEmail,
                'password' => Hash::make($saPass),
                'access_type' => UserConst::SUPERADMIN,
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $this->info("Seeded default Super Admin: {$saName} ({$saEmail})");
        }
    }
}
