<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\TransportStatsOverview;
use App\Models\Trip;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-home';

    public function getTitle(): string
    {
        return 'Transport Management Dashboard';
    }
}
