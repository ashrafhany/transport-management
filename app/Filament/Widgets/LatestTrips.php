<?php

namespace App\Filament\Widgets;

use App\Models\Trip;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LatestTrips extends BaseWidget
{
    protected static ?string $heading = 'Latest Trips';
    protected static ?int $sort = 3;

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Trip::query()->latest('start_time')->limit(5)
            )
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('Trip ID')
                    ->sortable(),
                Tables\Columns\TextColumn::make('driver.name')
                    ->label('Driver'),
                Tables\Columns\TextColumn::make('vehicle.registration_number')
                    ->label('Vehicle'),
                Tables\Columns\TextColumn::make('start_time')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('end_time')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'scheduled' => 'gray',
                        'in_progress' => 'warning',
                        'completed' => 'success',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->defaultSort('start_time', 'desc');
    }
}
