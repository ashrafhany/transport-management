<?php

namespace App\Filament\Resources\CompanyResource\RelationManagers;

use App\Models\Vehicle;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class VehiclesRelationManager extends RelationManager
{
    protected static string $relationship = 'vehicles';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Vehicle Information')
                    ->schema([
                        Forms\Components\TextInput::make('make')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('model')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('year')
                            ->required()
                            ->numeric()
                            ->minValue(1950)
                            ->maxValue(date('Y') + 1),
                        Forms\Components\TextInput::make('license_plate')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('capacity')
                            ->numeric()
                            ->minValue(1),
                        Forms\Components\Select::make('status')
                            ->options([
                                Vehicle::STATUS_ACTIVE => 'Active',
                                Vehicle::STATUS_MAINTENANCE => 'Maintenance',
                                Vehicle::STATUS_OUT_OF_SERVICE => 'Out of Service',
                            ])
                            ->default(Vehicle::STATUS_ACTIVE)
                            ->required(),
                        Forms\Components\DatePicker::make('last_maintenance_date'),
                    ])
                    ->columns(2),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('license_plate')
            ->columns([
                Tables\Columns\TextColumn::make('make')
                    ->searchable(),
                Tables\Columns\TextColumn::make('model')
                    ->searchable(),
                Tables\Columns\TextColumn::make('year')
                    ->sortable(),
                Tables\Columns\TextColumn::make('license_plate')
                    ->searchable(),
                Tables\Columns\SelectColumn::make('status')
                    ->options([
                        Vehicle::STATUS_ACTIVE => 'Active',
                        Vehicle::STATUS_MAINTENANCE => 'Maintenance',
                        Vehicle::STATUS_OUT_OF_SERVICE => 'Out of Service',
                    ])
                    ->sortable(),
                Tables\Columns\TextColumn::make('trips_count')
                    ->counts('trips')
                    ->label('Trips'),
                Tables\Columns\IconColumn::make('availability')
                    ->label('Available Now')
                    ->boolean()
                    ->getStateUsing(function (Vehicle $record): bool {
                        return $record->isAvailable(now(), now()->addHour());
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        Vehicle::STATUS_ACTIVE => 'Active',
                        Vehicle::STATUS_MAINTENANCE => 'Maintenance',
                        Vehicle::STATUS_OUT_OF_SERVICE => 'Out of Service',
                    ]),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
