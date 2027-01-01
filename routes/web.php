<?php

use App\Http\Controllers\Admin\BudgetController;
use App\Http\Controllers\Admin\ComparisonController;
use App\Http\Controllers\Admin\DailyReportController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ExpenseController;
use App\Http\Controllers\Admin\HistoryController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('admin.dashboard');
});

Route::get('/login', [AuthController::class, 'login'])->name('login');
Route::post('/login', [AuthController::class, 'doLogin'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/auth/impersonate', [AuthController::class, 'impersonate'])->name('impersonate.consume');
Route::middleware('auth')->post('/auth/impersonate/extend', [AuthController::class, 'extendImpersonation'])->name('impersonate.extend');

Route::middleware(['auth', 'access_type:1,2'])->prefix('admin')->name('admin.')->group(function () {
    // 4. Dasbor Laporan
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    // Riwayat Terpadu (Timeline & Kalender ala Expense Manager)
    Route::get('/history', [HistoryController::class, 'index'])->name('history.index');

    // 1. Riwayat Kas
    Route::prefix('cash')->name('cash.')->group(function () {
        Route::get('/', [DailyReportController::class, 'index'])->name('index');
        Route::get('/by-date/{date}', [DailyReportController::class, 'showByDate'])->name('by_date');
        Route::post('/store', [DailyReportController::class, 'store'])->name('store');
    });

    // 2. Pengeluaran
    Route::prefix('expenses')->name('expenses.')->group(function () {
        Route::get('/', [ExpenseController::class, 'index'])->name('index');
        Route::get('/period-detail', [ExpenseController::class, 'periodCategoryDetail'])->name('period_detail');
        Route::post('/store', [ExpenseController::class, 'store'])->name('store');
        Route::put('/{id}', [ExpenseController::class, 'update'])->name('update');
        Route::delete('/{id}', [ExpenseController::class, 'destroy'])->name('destroy');
    });

    // 3. Anggaran & Kelola Kategori
    Route::prefix('budgets')->name('budgets.')->group(function () {
        Route::get('/', [BudgetController::class, 'index'])->name('index');
        Route::post('/allocations', [BudgetController::class, 'saveAllocations'])->name('allocations.save');
        Route::post('/categories', [BudgetController::class, 'storeCategory'])->name('categories.store');
        Route::put('/categories/{id}', [BudgetController::class, 'updateCategory'])->name('categories.update');
        Route::delete('/categories/{id}', [BudgetController::class, 'destroyCategory'])->name('categories.destroy');
    });

    // 5. Perbandingan
    Route::get('/comparison', [ComparisonController::class, 'index'])->name('comparison.index');

    // 6. Pengaturan (Backup, Log Aktivitas, Mutasi Kas) & 7. Notifikasi
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/', [SettingsController::class, 'index'])->name('index');
        Route::get('/backup', [SettingsController::class, 'backup'])->name('backup');
        Route::middleware('access_type:1')->post('/restore', [SettingsController::class, 'restore'])->name('restore');
    });

    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::post('/{id}/read', [SettingsController::class, 'markNotificationRead'])->name('read');
        Route::post('/read-all', [SettingsController::class, 'markAllNotificationsRead'])->name('read_all');
    });

    // Profil
    Route::prefix('profile')->name('profile.')->group(function () {
        Route::get('/change-password', [UserController::class, 'changePassword'])->name('change_password');
        Route::post('/change-password', [UserController::class, 'doChangePassword'])->name('do_change_password');
    });

    // Manajemen Pengguna (Super Admin only)
    Route::middleware('access_type:1')->prefix('users')->name('users.')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::get('/add', [UserController::class, 'add'])->name('add');
        Route::post('/create', [UserController::class, 'doCreate'])->name('create');
        Route::get('/detail/{id}', [UserController::class, 'detail'])->name('detail');
        Route::get('/update/{id}', [UserController::class, 'update'])->name('update');
        Route::post('/update/{id}', [UserController::class, 'doUpdate'])->name('doUpdate');
        Route::delete('/delete/{id}', [UserController::class, 'delete'])->name('delete');
        Route::post('/reset-password/{id}', [UserController::class, 'resetPassword'])->name('resetPassword');
    });
});
