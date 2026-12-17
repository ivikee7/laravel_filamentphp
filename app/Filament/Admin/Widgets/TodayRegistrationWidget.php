<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Registration;
use Carbon\Carbon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TodayRegistrationWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;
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

        $todayCount = Registration::query()
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->count();

        $thisMonthCount = Registration::query()
            ->whereBetween('created_at', [$thisMonthStart, $thisMonthEnd])
            ->count();

        $lastMonthCount = Registration::query()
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

        $chartData = [];
        for ($i = 6; $i >= 0; $i--) {
            $monthStart = $thisMonthStart->copy()->subMonths($i);
            $monthEnd = $monthStart->copy()->endOfMonth();
            $chartData[] = Registration::query()
                ->whereBetween('created_at', [$monthStart, $monthEnd])
                ->count();
        }

        return [
            Stat::make("Today's Registrations", $todayCount)
                ->description($trendDescription)
                ->descriptionIcon($trendIcon)
                ->color($color)
                ->chart($chartData),
        ];
    }
}
