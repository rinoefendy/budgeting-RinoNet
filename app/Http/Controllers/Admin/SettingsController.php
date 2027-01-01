<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Usecase\Budgeting\SettingsUsecase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SettingsController extends Controller
{
    public function __construct(
        protected SettingsUsecase $usecase
    ) {}

    public function index(Request $request): View
    {
        $tab = $request->string('tab', 'backup')->toString();
        $search = trim($request->string('q')->toString()) ?: null;
        $month = \App\Usecase\Budgeting\BudgetingHelper::resolveActiveMonth($request);

        $activityLogs = $this->usecase->getActivityLogs($search);
        $mutationsData = $this->usecase->getCashMutations($month);

        return view('_admin.budgeting.settings', [
            'pageTitle' => 'Pengaturan',
            'tab' => $tab,
            'search' => $search,
            'month' => $month,
            'activityLogs' => $activityLogs,
            'mutations' => $mutationsData['mutations'],
            'totalIn' => $mutationsData['total_in'],
            'totalOut' => $mutationsData['total_out'],
        ]);
    }

    public function backup(): StreamedResponse
    {
        $payload = $this->usecase->exportStatePayload();
        $filename = 'backup-budgeting-rinonet-'.now()->format('Y-m-d-His').'.json';

        return response()->streamDownload(function () use ($payload) {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }, $filename, [
            'Content-Type' => 'application/json; charset=UTF-8',
        ]);
    }

    public function restore(Request $request): RedirectResponse
    {
        $request->validate([
            'backup_file' => ['required', 'file', 'max:10240'], // max 10MB
            'confirm_text' => ['required', 'in:RESTORE'],
        ], [
            'confirm_text.in' => 'Ketik RESTORE dengan huruf kapital untuk mengonfirmasi penimpaan data.',
        ]);

        $raw = file_get_contents($request->file('backup_file')->getRealPath());
        $decoded = json_decode((string) $raw, true);

        if (! is_array($decoded)) {
            return back()->with('error', 'File bukan JSON yang valid.');
        }

        try {
            $counts = $this->usecase->restoreStatePayload($decoded);

            return back()->with('success', sprintf(
                'Restore berhasil: %d kategori, %d laporan kas, dan %d pengeluaran dipulihkan.',
                $counts['categories'],
                $counts['dailyReports'],
                $counts['expenses']
            ));
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal restore: '.$e->getMessage());
        }
    }

    public function markNotificationRead(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $this->usecase->markNotificationRead($id);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        $month = $request->string('month')->toString();
        $period = $request->string('period')->toString();
        $categoryId = $request->integer('category_id');

        if ($month && $period && $categoryId) {
            return redirect()->route('admin.budgets.index', [
                'month' => $month,
                'open_period' => $period,
                'open_category' => $categoryId,
            ]);
        }

        return back();
    }

    public function markAllNotificationsRead(): RedirectResponse
    {
        $this->usecase->markAllNotificationsRead();

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
