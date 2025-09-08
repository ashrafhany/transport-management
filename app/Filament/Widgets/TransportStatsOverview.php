<?php

namespace App\Filament\Widgets;

use App\Models\Driver;
use App\Models\Trip;
use App\Models\Vehicle;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Cache;

class TransportStatsOverview extends BaseWidget
{
    protected static ?string $pollingInterval = '60s';
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        // Cache the stats for 10 minutes to improve performance
        $activeTripsCount = Cache::remember('active_trips_count', 600, function () {
            return Trip::inProgress()->count();
        });

        $availableDriversCount = Cache::remember('available_drivers_count', 600, function () {
            $now = now();
            $oneHourLater = $now->copy()->addHour();

            return Driver::whereDoesntHave('trips', function ($query) use ($now, $oneHourLater) {
                $query->where(function ($q) use ($now, $oneHourLater) {
                    $q->where(function ($q) use ($now, $oneHourLater) {
                        $q->where('start_time', '>=', $now)
                          ->where('start_time', '<', $oneHourLater);
                    })->orWhere(function ($q) use ($now, $oneHourLater) {
                        $q->where('end_time', '>', $now)
                          ->where('end_time', '<=', $oneHourLater);
                    })->orWhere(function ($q) use ($now, $oneHourLater) {
                        $q->where('start_time', '<=', $now)
                          ->where('end_time', '>=', $oneHourLater);
                    });
                })->whereNotIn('status', [Trip::STATUS_CANCELLED]);
            })->count();
        });

        $availableVehiclesCount = Cache::remember('available_vehicles_count', 600, function () {
            $now = now();
            $oneHourLater = $now->copy()->addHour();

            return Vehicle::where('status', Vehicle::STATUS_ACTIVE)
                ->whereDoesntHave('trips', function ($query) use ($now, $oneHourLater) {
                    $query->where(function ($q) use ($now, $oneHourLater) {
                        $q->where(function ($q) use ($now, $oneHourLater) {
                            $q->where('start_time', '>=', $now)
                              ->where('start_time', '<', $oneHourLater);
                        })->orWhere(function ($q) use ($now, $oneHourLater) {
                            $q->where('end_time', '>', $now)
                              ->where('end_time', '<=', $oneHourLater);
                        })->orWhere(function ($q) use ($now, $oneHourLater) {
                            $q->where('start_time', '<=', $now)
                              ->where('end_time', '>=', $oneHourLater);
                        });
                    })->whereNotIn('status', [Trip::STATUS_CANCELLED]);
                })->count();
        });

        $tripsCompletedThisMonth = Cache::remember('trips_completed_this_month', 600, function () {
            return Trip::completedThisMonth()->count();
        });

        return [
            Stat::make('Active Trips', $activeTripsCount)
                ->description('Currently in progress')
                ->descriptionIcon('heroicon-m-truck')
                ->color('primary'),
            Stat::make('Available Drivers', $availableDriversCount)
                ->description('Ready for assignment')
                ->descriptionIcon('heroicon-m-user')
                ->color('success'),
            Stat::make('Available Vehicles', $availableVehiclesCount)
                ->description('Ready for assignment')
                ->descriptionIcon('heroicon-m-truck')
                ->color('success'),
            Stat::make('Trips Completed This Month', $tripsCompletedThisMonth)
                ->description('For the current month')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('info'),
        ];
    }
}
