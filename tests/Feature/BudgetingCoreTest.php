<?php

use App\Constants\DatabaseConst;
use App\Constants\UserConst;
use App\Models\User;
use App\Usecase\Budgeting\BudgetUsecase;
use App\Usecase\Budgeting\DailyReportUsecase;
use App\Usecase\Budgeting\DashboardReportUsecase;
use Illuminate\Support\Facades\DB;

it('calculates daily cash total, difference, and upserts same date without duplicating', function () {
    $usecase = app(DailyReportUsecase::class);
    $testDate = '2099-01-05';

    DB::table(DatabaseConst::DAILY_REPORTS())->where('report_date', $testDate)->delete();

    $saved = $usecase->upsert([
        'report_date' => $testDate,
        'saldo_tripay' => '1.000.000',
        'saldo_bsi' => '500.000',
        'saldo_bca' => '250.000',
        'saldo_mandiri' => '100.000',
        'saldo_bri' => '100.000',
        'saldo_emoney' => '50.000',
        'billing_income' => '1.800.000',
        'manual_income' => '1.900.000',
    ]);

    expect((int) $saved->total_balance)->toBe(2000000)
        ->and((int) $saved->balance_difference)->toBe(200000)
        ->and((int) $saved->manual_income)->toBe(1900000);

    // Upsert same date should overwrite, not duplicate
    $updated = $usecase->upsert([
        'report_date' => $testDate,
        'saldo_tripay' => '2.000.000',
        'billing_income' => '2.500.000',
        'manual_income' => '2.100.000',
    ]);

    expect((int) $updated->total_balance)->toBe(2000000)
        ->and((int) $updated->balance_difference)->toBe(-500000)
        ->and(DB::table(DatabaseConst::DAILY_REPORTS())->where('report_date', $testDate)->count())->toBe(1);

    DB::table(DatabaseConst::DAILY_REPORTS())->where('report_date', $testDate)->delete();
});

it('computes checkpoint target profit, real profit, and excludes Penarikan Profit from category donut', function () {
    $dashboard = app(DashboardReportUsecase::class);
    $data = $dashboard->getDashboardData('2026-05');

    expect($data['checkpoints'])->toHaveCount(3);
    foreach ($data['checkpoints'] as $cp) {
        expect($cp['target_profit'])->toBe($cp['prev_income'] - $cp['period_budget']);
        expect($cp['real_profit'])->toBe($cp['income'] - $cp['expense']);
        expect($cp['is_on_target'])->toBe($cp['real_profit'] >= $cp['target_profit']);
    }

    $cards = $data['monthly_cards'];
    expect($cards['laba_usaha']['current'])->toBe($cards['laba']['current'] + $cards['profit_withdrawal']['current']);
    expect($data['charts']['category_donut']['labels'])->not->toContain('Penarikan Profit');
});

it('blocks deleting a used category without reassignment and allows Admin vs Super Admin access control', function () {
    $budgetUsecase = app(BudgetUsecase::class);
    $usedCatId = (int) DB::table(DatabaseConst::EXPENSES())->value('category_id');

    expect(fn () => $budgetUsecase->deleteCategory($usedCatId, null))
        ->toThrow(InvalidArgumentException::class);

    $superAdmin = User::where('access_type', UserConst::SUPERADMIN)->first();
    $tempAdmin = new User([
        'name' => 'temp_admin_test',
        'email' => 'temp_admin_test@local.test',
        'access_type' => UserConst::ADMIN,
        'is_active' => 1,
    ]);
    $tempAdmin->id = 999999;

    $this->actingAs($tempAdmin)->get(route('admin.dashboard'))->assertOk();
    $this->actingAs($tempAdmin)->get(route('admin.history.index'))->assertOk();
    $this->actingAs($tempAdmin)->get(route('admin.cash.index'))->assertOk();
    $this->actingAs($tempAdmin)->get(route('admin.expenses.index'))->assertOk();
    $this->actingAs($tempAdmin)->get(route('admin.budgets.index'))->assertOk();
    $this->actingAs($tempAdmin)->get(route('admin.comparison.index'))->assertOk();
    $this->actingAs($tempAdmin)->get(route('admin.settings.index'))->assertOk();

    // Admin must be blocked (403) from destructive Restore JSON endpoint
    $this->actingAs($tempAdmin)->post(route('admin.settings.restore'), [
        'confirm_text' => 'RESTORE',
    ])->assertForbidden();

    // Super Admin can access dashboard and users
    $this->actingAs($superAdmin)->get(route('admin.dashboard'))->assertOk();
    $this->actingAs($superAdmin)->get(route('admin.users.index'))->assertOk();
});

it('allows superadmin login using either username or email', function () {
    $pass = (string) env('SUPERADMIN_PASSWORD');

    $this->post(route('login.post'), [
        'email' => 'RinoEfendy',
        'password' => $pass,
    ])->assertRedirect(route('admin.dashboard'));

    $this->post(route('logout'));

    $this->post(route('login.post'), [
        'email' => 'rinoefendy65@gmail.com',
        'password' => $pass,
    ])->assertRedirect(route('admin.dashboard'));
});

it('syncs new users write-through to central_auth and respects global deactivation', function () {
    $superAdmin = User::query()->where('access_type', UserConst::SUPERADMIN)->firstOrFail();
    $unique = 'wt_'.substr(md5((string) microtime(true)), 0, 8);
    $email = "{$unique}@example.com";

    try {
        // 1. Create user from Budgeting RinoNet UI route -> writes through to central_auth
        $this->actingAs($superAdmin)
            ->post(route('admin.users.create'), [
                'name' => $unique,
                'email' => $email,
                'access_type' => UserConst::ADMIN,
            ])
            ->assertRedirect(route('admin.users.index'));

        $centralUser = DB::connection('central_auth')->table('users')->where('email', $email)->first();
        expect($centralUser)->not->toBeNull();
        expect((bool) $centralUser->is_superadmin)->toBeFalse();

        $appId = DB::connection('central_auth')->table('apps')->where('code', 'budgeting_rinonet')->value('id');
        $access = DB::connection('central_auth')->table('user_app_access')
            ->where('user_id', $centralUser->id)
            ->where('app_id', $appId)
            ->first();
        expect($access)->not->toBeNull();
        expect($access->role)->toBe('admin');

        // 2. New user can immediately log in to Budgeting RinoNet via central_auth
        $this->post(route('logout'));
        $this->post(route('login.post'), [
            'email' => $unique,
            'password' => UserConst::DEFAULT_PASSWORD,
        ])->assertRedirect(route('admin.dashboard'));

        // 3. Global deactivation in central_auth immediately blocks Budgeting login
        $this->post(route('logout'));
        DB::connection('central_auth')->table('users')->where('id', $centralUser->id)->update(['is_active' => false]);

        $this->post(route('login.post'), [
            'email' => $unique,
            'password' => UserConst::DEFAULT_PASSWORD,
        ])->assertSessionHasErrors('login_error');
    } finally {
        DB::table('users')->where('email', $email)->delete();
        // Clean up central_auth using default superuser credentials via Portal DB if needed
        if (isset($centralUser->id)) {
            DB::connection('central_auth')->table('users')->where('id', $centralUser->id)->update([
                'is_active' => false,
                'deleted_at' => now(),
            ]);
        }
    }
});
