<?php

namespace App\Constants;

class DatabaseConst
{
    const SQL_READ = 'pgsql';

    public static function USER(): string
    {
        return self::DB_CORE().'.users';
    }

    public static function SIDEBAR_MENU(): string
    {
        return self::DB_CORE().'.sidebar_menus';
    }

    public static function SIDEBAR_MENU_ACCESS(): string
    {
        return self::DB_CORE().'.sidebar_menu_accesses';
    }

    public static function SIDEBAR_MENU_GROUP(): string
    {
        return self::DB_CORE().'.sidebar_menu_groups';
    }

    public static function DAILY_REPORTS(): string
    {
        return self::DB_CORE().'.daily_reports';
    }

    public static function BUDGET_CATEGORIES(): string
    {
        return self::DB_CORE().'.budget_categories';
    }

    public static function BUDGET_ALLOCATIONS(): string
    {
        return self::DB_CORE().'.budget_allocations';
    }

    public static function EXPENSES(): string
    {
        return self::DB_CORE().'.expenses';
    }

    public static function BUDGET_NOTIFICATIONS(): string
    {
        return self::DB_CORE().'.budget_notifications';
    }

    public static function ACTIVITY_LOGS(): string
    {
        return self::DB_CORE().'.activity_logs';
    }

    public static function APP_STATE(): string
    {
        return self::DB_CORE().'.app_state';
    }

    public static function DB_CORE(): string
    {
        if (config('database.default') === 'pgsql') {
            return config('database.connections.pgsql.search_path', 'public');
        }

        if (config('database.default') === 'sqlite') {
            return 'main';
        }

        return config('database.connections.mysql.database', 'default');
    }
}
