<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Usecase\Budgeting\DashboardReportUsecase;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected DashboardReportUsecase $usecase
    ) {}

    public function index(Request $request): View
    {
        $month = \App\Usecase\Budgeting\BudgetingHelper::resolveActiveMonth($request);

        $data = $this->usecase->getDashboardData($month);

        return view('_admin.budgeting.dashboard', [
            'pageTitle' => 'Dasbor Laporan',
            'data' => $data,
        ]);
    }
}
