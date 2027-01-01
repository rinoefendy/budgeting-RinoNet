<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Usecase\Budgeting\BudgetUsecase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BudgetController extends Controller
{
    public function __construct(
        protected BudgetUsecase $usecase
    ) {}

    public function index(Request $request): View
    {
        $month = \App\Usecase\Budgeting\BudgetingHelper::resolveActiveMonth($request);

        $data = $this->usecase->getMonthlyBudgetTables($month);

        return view('_admin.budgeting.budgets', [
            'pageTitle' => 'Anggaran',
            'data' => $data,
            'openCategoryId' => $request->integer('open_category') ?: null,
            'openPeriod' => $request->string('open_period')->toString() ?: null,
        ]);
    }

    public function saveAllocations(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'allocations' => ['required', 'array'],
            'allocations.*' => ['required', 'array'],
        ]);

        $this->usecase->saveAllocations($validated['allocations']);

        return back()->with('success', 'Nominal anggaran 3 periode berhasil disimpan.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:budget_categories,name'],
            'type' => ['required', 'in:Rutin,Insidental'],
        ]);

        $this->usecase->createCategory($validated['name'], $validated['type']);

        return back()->with('success', 'Kategori anggaran berhasil ditambahkan.');
    }

    public function updateCategory(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:budget_categories,name,'.$id],
            'type' => ['required', 'in:Rutin,Insidental'],
        ]);

        $this->usecase->updateCategory($id, $validated['name'], $validated['type']);

        return back()->with('success', 'Kategori anggaran berhasil diperbarui.');
    }

    public function destroyCategory(Request $request, int $id): RedirectResponse
    {
        $reassignTo = $request->integer('reassign_to') ?: null;

        try {
            $this->usecase->deleteCategory($id, $reassignTo);

            return back()->with('success', 'Kategori anggaran berhasil dihapus.');
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
