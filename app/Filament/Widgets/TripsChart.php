<?php

namespace App\Filament\Widgets;

use App\Models\Trip;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class TripsChart extends ChartWidget
{
    protected static ?string $heading = 'Trips per Day';
    protected static ?int $sort = 2;

    protected function getData(): array
    {
        // Get trips grouped by day for the last 30 days
        $data = [];
        $labels = [];

        $startDate = Carbon::now()->subDays(30);
        $endDate = Carbon::now();

        // Create array of all dates in the period
        $dates = [];
        for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
            $dates[$date->format('Y-m-d')] = 0;
        }

        // Get trip counts by date
        $trips = Trip::selectRaw('DATE(start_time) as date, COUNT(*) as count')
            ->whereDate('start_time', '>=', $startDate)
            ->whereDate('start_time', '<=', $endDate)
            ->groupBy('date')
            ->get()
            ->pluck('count', 'date')
            ->toArray();

        // Merge the trips into our dates array
        $counts = $dates;
        foreach ($trips as $date => $count) {
            $counts[$date] = $count;
        }

        // Format for the chart
        foreach ($counts as $date => $count) {
            $labels[] = Carbon::parse($date)->format('M d');
            $data[] = $count;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Trips',
                    'data' => $data,
                    'backgroundColor' => '#36A2EB',
                    'borderColor' => '#36A2EB',
                    'fill' => false,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
