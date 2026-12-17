<?php

namespace App\Filament\Admin\Widgets;

use App\Models\User;
use Carbon\Carbon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TodayAdmissionWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 2;
    protected int|string|array $columnSpan = 1;
    protected ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        $todayStart = Carbon::today()->startOfDay();
        $todayEnd = Carbon::today()->endOfDay();

        $thisMonthStart = Carbon::now()->startOfMonth();
        $thisMonthEnd = Carbon::now()->endOfMonth();

        $lastMonthStart = $thisMonthStart->copy()->subMonth();
        $lastMonthEnd = $lastMonthStart->copy()->endOfMonth();

        $todayCount = User::query()
            ->has('student')
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->count();

        $thisMonthCount = User::query()
            ->has('student')
            ->whereBetween('created_at', [$thisMonthStart, $thisMonthEnd])
            ->count();

        $lastMonthCount = User::query()
            ->has('student')
            ->whereBetween('created_at', [$lastMonthStart, $lastMonthEnd])
            ->count();

        $difference = $thisMonthCount - $lastMonthCount;
        $percentageChange = $lastMonthCount > 0
            ? round(($difference / $lastMonthCount) * 100, 1)
            : ($thisMonthCount > 0 ? 100 : 0);

        $isPositive = $percentageChange >= 0;
        $trendIcon = $isPositive ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down';
        $trendDescription = "This month: {$thisMonthCount} (" . ($isPositive ? '+' : '') . "{$percentageChange}% vs last month: {$lastMonthCount})";
        $color = $isPositive ? 'success' : 'danger';

        $chartStart = Carbon::today()->subDays(29)->startOfDay();
        $dailyCounts = User::query()
            ->has('student')
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->whereBetween('created_at', [$chartStart, $todayEnd])
            ->groupByRaw('DATE(created_at)')
            ->pluck('count', 'date');

        $chartData = [];
        for ($i = 29; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i)->toDateString();
            $chartData[] = (int) ($dailyCounts[$date] ?? 0);
        }

        return [
            Stat::make("Today's Admissions", $todayCount)
                ->description($trendDescription)
                ->descriptionIcon($trendIcon)
                ->color($color)
                ->chart($chartData),
        ];
    }
}
