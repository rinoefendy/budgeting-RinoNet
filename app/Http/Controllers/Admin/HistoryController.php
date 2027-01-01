<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Usecase\Budgeting\BudgetingHelper;
use App\Usecase\Budgeting\BudgetUsecase;
use App\Usecase\Budgeting\HistoryUsecase;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HistoryController extends Controller
{
    public function __construct(
        protected HistoryUsecase $usecase,
        protected BudgetUsecase $budgetUsecase
    ) {}

    public function index(Request $request): View
    {
        $month = BudgetingHelper::resolveActiveMonth($request);
        $direction = $request->string('direction', 'all')->toString();
        if (! in_array($direction, ['all', 'in', 'out'], true)) {
            $direction = 'all';
        }
        $categoryId = $request->integer('category_id') ?: null;
        $search = trim($request->string('q')->toString()) ?: null;
        $selectedDate = $request->string('date')->toString();
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate) || ! str_starts_with($selectedDate, $month)) {
            $selectedDate = null;
        }

        $data = $this->usecase->getMonthlyTimeline($month, $direction, $categoryId, $search, $selectedDate);
        $categories = $this->budgetUsecase->getCategoriesWithAllocations();

        return view('_admin.budgeting.history', [
            'pageTitle' => 'Riwayat & Mutasi',
            'month' => $month,
            'data' => $data,
            'categories' => $categories,
        ]);
    }
}
