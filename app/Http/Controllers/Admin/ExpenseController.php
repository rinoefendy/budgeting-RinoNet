<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Usecase\Budgeting\BudgetUsecase;
use App\Usecase\Budgeting\ExpenseUsecase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function __construct(
        protected ExpenseUsecase $usecase,
        protected BudgetUsecase $budgetUsecase
    ) {}

    public function index(Request $request): View
    {
        $month = \App\Usecase\Budgeting\BudgetingHelper::resolveActiveMonth($request);

        $categoryId = $request->integer('category_id') ?: null;
        $periodKey = $request->string('period')->toString() ?: null;
        $search = trim($request->string('q')->toString()) ?: null;

        $data = $this->usecase->getMonthlyList($month, $categoryId, $periodKey, $search);
        $categories = $this->budgetUsecase->getCategoriesWithAllocations();

        return view('_admin.budgeting.expenses', [
            'pageTitle' => 'Pengeluaran',
            'month' => $month,
            'categoryId' => $categoryId,
            'periodKey' => $periodKey,
            'search' => $search,
            'expenses' => $data['expenses'],
            'totalAmount' => $data['total_amount'],
            'categories' => $categories,
        ]);
    }

    public function periodCategoryDetail(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'period' => ['required', 'in:1-10,11-20,21-end'],
            'category_id' => ['required', 'integer'],
        ]);

        return response()->json(
            $this->usecase->getPeriodCategoryExpenses(
                $validated['month'],
                $validated['period'],
                (int) $validated['category_id']
            )
        );
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'expense_date' => ['required', 'date_format:Y-m-d'],
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', 'exists:budget_categories,id'],
            'amount' => ['required', 'string', 'max:30'],
            'save_and_new' => ['nullable', 'boolean'],
        ]);

        $id = $this->usecase->create($validated);
        $month = substr($validated['expense_date'], 0, 7);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'id' => $id, 'message' => 'Pengeluaran berhasil dicatat.']);
        }

        $redirect = $request->boolean('from_global')
            ? back()->with('success', 'Pengeluaran berhasil dicatat.')
            : redirect()->route('admin.expenses.index', ['month' => $month])
                ->with('success', 'Pengeluaran berhasil dicatat.');

        if ($request->boolean('save_and_new')) {
            $redirect->with('reopen_expense_modal_date', $validated['expense_date']);
        }

        return $redirect;
    }

    public function update(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'expense_date' => ['required', 'date_format:Y-m-d'],
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', 'exists:budget_categories,id'],
            'amount' => ['required', 'string', 'max:30'],
        ]);

        $this->usecase->update($id, $validated);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Pengeluaran berhasil diperbarui.']);
        }

        return back()->with('success', 'Pengeluaran berhasil diperbarui.');
    }

    public function destroy(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $this->usecase->delete($id);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Pengeluaran berhasil dihapus.']);
        }

        return back()->with('success', 'Pengeluaran berhasil dihapus.');
    }
}
