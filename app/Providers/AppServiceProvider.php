<?php

namespace App\Providers;

use App\Usecase\Admin\SidebarMenuUsecase;
use App\Usecase\Budgeting\BudgetingHelper;
use App\Usecase\Budgeting\SettingsUsecase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Livewire\Blaze\Blaze;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (! app()->runningInConsole()) {
            $req = request();
            $host = $req->getHost();
            $isHttpsProxy = $req->header('X-Forwarded-Proto') === 'https'
                || str_contains((string) $req->header('CF-Visitor'), 'https')
                || ! in_array($host, ['127.0.0.1', 'localhost', '::1'], true);

            if ($isHttpsProxy) {
                \Illuminate\Support\Facades\URL::forceScheme('https');
            }
        }

        Blaze::optimize()->in(
            resource_path('views/components'),
            fold: true,
        );

        View::composer(['_admin._layout.*', '_admin.budgeting.*'], function ($view) {
            if (! Auth::check()) {
                return;
            }

            static $memo = null;
            if ($memo === null) {
                $memo = \Illuminate\Support\Facades\Cache::remember('rn_header_state_v1', 60, function () {
                    $notifications = app(SettingsUsecase::class)->getNotifications();

                    return [
                        'over_budget' => BudgetingHelper::hasCurrentPeriodOverBudget(),
                        'notifications' => $notifications['items'],
                        'unread_count' => $notifications['unread_count'],
                        'categories' => \Illuminate\Support\Facades\DB::table(\App\Constants\DatabaseConst::BUDGET_CATEGORIES())
                            ->orderBy('sort_order')
                            ->orderBy('name')
                            ->select('id', 'name', 'type')
                            ->get(),
                    ];
                });
            }

            $activeMonth = request()?->session()?->get('budgeting_month', now()->format('Y-m')) ?: now()->format('Y-m');

            $view->with([
                'budgetHasOverBudget' => $memo['over_budget'],
                'headerNotifications' => $memo['notifications'],
                'headerUnreadCount' => $memo['unread_count'],
                'globalCategories' => $memo['categories'],
                'globalActiveMonth' => $activeMonth,
            ]);
        });

        View::composer('_admin._layout.sidebar.*', function ($view) {
            if (! Auth::check()) {
                return;
            }

            $usecase = app(SidebarMenuUsecase::class);
            $accessType = Auth::user()->access_type;
            $groups = $usecase->getGroupKeys();
            $sidebarMenus = [];

            foreach ($groups as $group) {
                $result = $usecase->getMenusForSidebar($accessType, $group);
                $sidebarMenus[$group] = $result['data'] ?? [];
            }

            $view->with('sidebarMenus', $sidebarMenus);
        });
    }
}
