<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Usecase\Budgeting\DailyReportUsecase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DailyReportController extends Controller
{
    public function __construct(
        protected DailyReportUsecase $usecase
    ) {}

    public function index(Request $request): View
    {
        $month = \App\Usecase\Budgeting\BudgetingHelper::resolveActiveMonth($request);

        $data = $this->usecase->getMonthlyList($month);

        return view('_admin.budgeting.cash_history', [
            'pageTitle' => 'Riwayat Kas',
            'month' => $month,
            'reports' => $data['reports'],
            'summary' => $data['summary'],
        ]);
    }

    public function showByDate(string $date): JsonResponse
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return response()->json(['found' => false], 422);
        }

        $report = $this->usecase->getByDate($date);

        return response()->json([
            'found' => (bool) $report,
            'report' => $report,
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'report_date' => ['required', 'date_format:Y-m-d'],
            'saldo_tripay' => ['nullable', 'string', 'max:30'],
            'saldo_bsi' => ['nullable', 'string', 'max:30'],
            'saldo_bca' => ['nullable', 'string', 'max:30'],
            'saldo_mandiri' => ['nullable', 'string', 'max:30'],
            'saldo_bri' => ['nullable', 'string', 'max:30'],
            'saldo_emoney' => ['nullable', 'string', 'max:30'],
            'billing_income' => ['nullable', 'string', 'max:30'],
            'manual_income' => ['nullable', 'string', 'max:30'],
            'save_and_reset' => ['nullable', 'boolean'],
        ]);

        $saved = $this->usecase->upsert($validated);
        $month = substr($validated['report_date'], 0, 7);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Laporan kas tanggal '.$validated['report_date'].' berhasil disimpan.',
                'report' => $saved,
            ]);
        }

        $redirect = $request->boolean('from_global')
            ? back()->with('success', 'Laporan kas tanggal '.$validated['report_date'].' berhasil disimpan.')
            : redirect()->route('admin.cash.index', ['month' => $month])
                ->with('success', 'Laporan kas tanggal '.$validated['report_date'].' berhasil disimpan.');

        if ($request->boolean('save_and_reset')) {
            $redirect->with('reopen_cash_modal_date', $validated['report_date']);
        }

        return $redirect;
    }
}
