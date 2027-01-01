<?php

namespace App\Usecase\Budgeting;

use App\Constants\DatabaseConst;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BudgetingHelper
{
    public const PERIODS = ['1-10', '11-20', '21-end'];

    /**
     * Resolve active YYYY-MM from request query or session, persisting changes across menus.
     */
    public static function resolveActiveMonth(\Illuminate\Http\Request $request): string
    {
        $requested = $request->string('month')->toString();
        if (preg_match('/^\d{4}-\d{2}$/', $requested)) {
            $request->session()->put('budgeting_month', $requested);

            return $requested;
        }

        $saved = (string) $request->session()->get('budgeting_month', '');
        if (preg_match('/^\d{4}-\d{2}$/', $saved)) {
            return $saved;
        }

        return now()->format('Y-m');
    }

    /**
     * Parse Indonesian formatted integer string (e.g. "1.500.000" or "-250.000") to int.
     */
    public static function parseRupiah(mixed $value): int
    {
        if (is_int($value)) {
            return $value;
        }
        if (is_float($value)) {
            return (int) round($value);
        }
        $str = trim((string) $value);
        if ($str === '') {
            return 0;
        }
        $isNegative = str_starts_with($str, '-');
        $digits = preg_replace('/[^0-9]/', '', $str) ?? '0';
        $num = (int) ($digits === '' ? 0 : $digits);

        return $isNegative ? -$num : $num;
    }

    /**
     * Format integer Rupiah with Indonesian thousand separator.
     */
    public static function formatRupiah(int $amount, bool $withPrefix = true): string
    {
        $prefix = $withPrefix ? ($amount < 0 ? '-Rp ' : 'Rp ') : ($amount < 0 ? '-' : '');

        return $prefix.number_format(abs($amount), 0, ',', '.');
    }

    /**
     * Return [startDate, endDate] strings (Y-m-d) for a month (YYYY-MM) and period key.
     *
     * @return array{0: string, 1: string}
     */
    public static function periodDateRange(string $monthKey, string $periodKey): array
    {
        $base = Carbon::createFromFormat('Y-m-d', $monthKey.'-01')->startOfDay();
        $lastDay = $base->daysInMonth;

        return match ($periodKey) {
            '1-10' => [$base->copy()->day(1)->toDateString(), $base->copy()->day(10)->toDateString()],
            '11-20' => [$base->copy()->day(11)->toDateString(), $base->copy()->day(20)->toDateString()],
            default => [$base->copy()->day(21)->toDateString(), $base->copy()->day($lastDay)->toDateString()],
        };
    }

    public static function currentPeriodKey(?Carbon $date = null): string
    {
        $day = ($date ?? now())->day;
        if ($day <= 10) {
            return '1-10';
        }
        if ($day <= 20) {
            return '11-20';
        }

        return '21-end';
    }

    public static function periodLabel(string $periodKey): string
    {
        return match ($periodKey) {
            '1-10' => 'Periode 1 (Tanggal 1 - 10)',
            '11-20' => 'Periode 2 (Tanggal 11 - 20)',
            default => 'Periode 3 (Tanggal 21 - Akhir Bulan)',
        };
    }

    public static function clearHeaderCache(): void
    {
        \Illuminate\Support\Facades\Cache::forget('rn_header_state_v1');
    }

    /**
     * Append-only activity log writer (no delete path in UI).
     */
    public static function logActivity(string $action, string $details = ''): void
    {
        $now = now();
        DB::table(DatabaseConst::ACTIVITY_LOGS())->insert([
            'user_id' => Auth::id(),
            'action' => mb_substr($action, 0, 120),
            'details' => $details,
            'ip_address' => request()?->ip(),
            'logged_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        self::clearHeaderCache();
    }

    /**
     * Sync budget threshold notifications for the current active period
     * (>= 80% warning, > 100% critical) and prune notifications older than 14 days.
     */
    public static function syncCurrentPeriodNotifications(): void
    {
        $now = now();
        $monthKey = $now->format('Y-m');
        $year = (int) $now->year;
        $month = (int) $now->month;
        $periodKey = self::currentPeriodKey($now);
        [$start, $end] = self::periodDateRange($monthKey, $periodKey);

        // Clean notifications older than 14 days
        DB::table(DatabaseConst::BUDGET_NOTIFICATIONS())
            ->where('notified_at', '<', $now->copy()->subDays(14))
            ->delete();

        $categories = DB::table(DatabaseConst::BUDGET_CATEGORIES().' as c')
            ->leftJoin(DatabaseConst::BUDGET_ALLOCATIONS().' as a', function ($join) use ($periodKey) {
                $join->on('a.category_id', '=', 'c.id')
                    ->where('a.period_key', '=', $periodKey);
            })
            ->select('c.id', 'c.name', DB::raw('COALESCE(a.amount, 0) as budget_amount'))
            ->get();

        $actuals = DB::table(DatabaseConst::EXPENSES())
            ->whereBetween('expense_date', [$start, $end])
            ->select('category_id', DB::raw('SUM(amount) as total_spent'))
            ->groupBy('category_id')
            ->pluck('total_spent', 'category_id');

        foreach ($categories as $cat) {
            $budget = (int) $cat->budget_amount;
            $spent = (int) ($actuals[$cat->id] ?? 0);

            if ($spent <= 0) {
                continue;
            }

            $percent = $budget > 0 ? round(($spent / $budget) * 100, 2) : 100.01;
            if ($percent < 80) {
                continue;
            }

            $level = $percent > 100 ? 'critical' : 'warning';
            $key = sprintf('budget-%d-%02d-%s-%d-%s', $year, $month, $periodKey, $cat->id, $level);
            $message = $level === 'critical'
                ? sprintf('KRITIS: Anggaran "%s" periode %s sudah melebihi batas (%.0f%%).', $cat->name, $periodKey, $percent)
                : sprintf('PERINGATAN: Anggaran "%s" periode %s telah mencapai %.0f%%.', $cat->name, $periodKey, $percent);

            $exists = DB::table(DatabaseConst::BUDGET_NOTIFICATIONS())
                ->where('notification_key', $key)
                ->exists();

            if ($exists) {
                DB::table(DatabaseConst::BUDGET_NOTIFICATIONS())
                    ->where('notification_key', $key)
                    ->update([
                        'message' => $message,
                        'usage_percent' => $percent,
                        'updated_at' => $now,
                    ]);
            } else {
                DB::table(DatabaseConst::BUDGET_NOTIFICATIONS())->insert([
                    'notification_key' => $key,
                    'year' => $year,
                    'month' => $month,
                    'period_key' => $periodKey,
                    'category_id' => $cat->id,
                    'level' => $level,
                    'message' => $message,
                    'usage_percent' => $percent,
                    'is_read' => false,
                    'notified_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    /**
     * True if any category in the current active period has exceeded 100% of its budget.
     */
    public static function hasCurrentPeriodOverBudget(): bool
    {
        $now = now();
        $monthKey = $now->format('Y-m');
        $periodKey = self::currentPeriodKey($now);
        [$start, $end] = self::periodDateRange($monthKey, $periodKey);

        $rows = DB::table(DatabaseConst::EXPENSES().' as e')
            ->leftJoin(DatabaseConst::BUDGET_ALLOCATIONS().' as a', function ($join) use ($periodKey) {
                $join->on('a.category_id', '=', 'e.category_id')
                    ->where('a.period_key', '=', $periodKey);
            })
            ->whereBetween('e.expense_date', [$start, $end])
            ->select(
                'e.category_id',
                DB::raw('SUM(e.amount) as total_spent'),
                DB::raw('COALESCE(MAX(a.amount), 0) as budget_amount')
            )
            ->groupBy('e.category_id')
            ->get();

        foreach ($rows as $row) {
            if ((int) $row->total_spent > (int) $row->budget_amount) {
                return true;
            }
        }

        return false;
    }
}
