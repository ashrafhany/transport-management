<?php

namespace App\Filament\Resources;

use App\Filament\Resources\VehicleResource\Pages;
use App\Filament\Resources\VehicleResource\RelationManagers;
use App\Models\Trip;
use App\Models\Vehicle;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class VehicleResource extends Resource
{
    protected static ?string $model = Vehicle::class;

    protected static ?string $navigationIcon = 'heroicon-o-truck';

    protected static ?string $navigationGroup = 'Transportation';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Vehicle Information')
                    ->schema([
                        Forms\Components\Select::make('company_id')
                            ->relationship('company', 'name')
                            ->required()
                            ->searchable()
                            ->preload(),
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

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('company.name')
                    ->sortable()
                    ->searchable(),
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
                    ->label('Total Trips'),
                Tables\Columns\IconColumn::make('availability')
                    ->label('Available Now')
                    ->boolean()
                    ->getStateUsing(function (Vehicle $record): bool {
                        return $record->isAvailable(now(), now()->addHour());
                    }),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('company')
                    ->relationship('company', 'name'),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        Vehicle::STATUS_ACTIVE => 'Active',
                        Vehicle::STATUS_MAINTENANCE => 'Maintenance',
                        Vehicle::STATUS_OUT_OF_SERVICE => 'Out of Service',
                    ]),
                Tables\Filters\Filter::make('available_now')
                    ->label('Available Now')
                    ->query(function (Builder $query): Builder {
                        $now = now();
                        $oneHourLater = $now->copy()->addHour();

                        return $query->where('status', Vehicle::STATUS_ACTIVE)
                            ->whereDoesntHave('trips', function (Builder $query) use ($now, $oneHourLater) {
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
                            });
                    }),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\TripsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVehicles::route('/'),
            'create' => Pages\CreateVehicle::route('/create'),
            'view' => Pages\ViewVehicle::route('/{record}'),
            'edit' => Pages\EditVehicle::route('/{record}/edit'),
        ];
    }
}
