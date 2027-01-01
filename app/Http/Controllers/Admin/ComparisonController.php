<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Usecase\Budgeting\BudgetUsecase;
use App\Usecase\Budgeting\ComparisonUsecase;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ComparisonController extends Controller
{
    public function __construct(
        protected ComparisonUsecase $usecase,
        protected BudgetUsecase $budgetUsecase
    ) {}

    public function index(Request $request): View
    {
        $year = $request->integer('year') ?: (int) now()->year;
        $months = $request->input('months');
        if (! is_array($months) || empty($months)) {
            $cur = (int) now()->month;
            $months = $cur > 1 ? [$cur - 1, $cur] : [1, 2];
        }

        $startDay = $request->integer('start_day', 1);
        $endDay = $request->integer('end_day', 10);
        $mode = $request->string('mode', 'financial')->toString();
        $categoryId = $request->integer('category_id') ?: null;

        $data = $this->usecase->compare($year, $months, $startDay, $endDay, $mode, $categoryId);
        $categories = $this->budgetUsecase->getCategoriesWithAllocations();

        return view('_admin.budgeting.comparison', [
            'pageTitle' => 'Perbandingan',
            'data' => $data,
            'categories' => $categories,
        ]);
    }
}
