<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TripResource\Pages;
use App\Filament\Resources\TripResource\RelationManagers;
use App\Models\Trip;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Validation\ValidationException;

class TripResource extends Resource
{
    protected static ?string $model = Trip::class;

    protected static ?string $navigationIcon = 'heroicon-o-map';

    protected static ?string $navigationGroup = 'Transportation';

    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Trip Information')
                    ->schema([
                        Forms\Components\Select::make('company_id')
                            ->relationship('company', 'name', fn (Builder $query) => $query->orderBy('name'))
                            ->required()
                            ->searchable()
                            ->preload()
                            ->live()
                            ->afterStateUpdated(fn (Forms\Set $set) => $set('driver_id', null)),
                        Forms\Components\Select::make('driver_id')
                            ->relationship('driver', 'name', function (Builder $query, Forms\Get $get) {
                                return $query->where('company_id', $get('company_id'))
                                    ->orderBy('name');
                            })
                            ->required()
                            ->searchable()
                            ->preload()
                            ->disabled(fn (Forms\Get $get) => !$get('company_id')),
                        Forms\Components\Select::make('vehicle_id')
                            ->relationship('vehicle', 'license_plate', function (Builder $query, Forms\Get $get) {
                                return $query->where('company_id', $get('company_id'))
                                    ->where('status', 'active')
                                    ->orderBy('license_plate');
                            })
                            ->required()
                            ->searchable()
                            ->preload()
                            ->disabled(fn (Forms\Get $get) => !$get('company_id')),
                        Forms\Components\DateTimePicker::make('start_time')
                            ->required(),
                        Forms\Components\DateTimePicker::make('end_time')
                            ->required()
                            ->after('start_time'),
                        Forms\Components\TextInput::make('origin')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('destination')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('status')
                            ->options([
                                Trip::STATUS_SCHEDULED => 'Scheduled',
                                Trip::STATUS_IN_PROGRESS => 'In Progress',
                                Trip::STATUS_COMPLETED => 'Completed',
                                Trip::STATUS_CANCELLED => 'Cancelled',
                            ])
                            ->required()
                            ->default(Trip::STATUS_SCHEDULED),
                        Forms\Components\Textarea::make('notes')
                            ->maxLength(65535)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ])->statePath('data');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->sortable(),
                Tables\Columns\TextColumn::make('company.name')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('driver.name')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('vehicle.license_plate')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('start_time')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('end_time')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('origin')
                    ->searchable(),
                Tables\Columns\TextColumn::make('destination')
                    ->searchable(),
                Tables\Columns\SelectColumn::make('status')
                    ->options([
                        Trip::STATUS_SCHEDULED => 'Scheduled',
                        Trip::STATUS_IN_PROGRESS => 'In Progress',
                        Trip::STATUS_COMPLETED => 'Completed',
                        Trip::STATUS_CANCELLED => 'Cancelled',
                    ])
                    ->sortable(),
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
                Tables\Filters\SelectFilter::make('driver')
                    ->relationship('driver', 'name'),
                Tables\Filters\SelectFilter::make('vehicle')
                    ->relationship('vehicle', 'license_plate'),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        Trip::STATUS_SCHEDULED => 'Scheduled',
                        Trip::STATUS_IN_PROGRESS => 'In Progress',
                        Trip::STATUS_COMPLETED => 'Completed',
                        Trip::STATUS_CANCELLED => 'Cancelled',
                    ]),
                Tables\Filters\Filter::make('current_trips')
                    ->label('Current Trips')
                    ->query(fn (Builder $query): Builder => $query->inProgress()),
                Tables\Filters\Filter::make('completed_this_month')
                    ->label('Completed This Month')
                    ->query(fn (Builder $query): Builder => $query->completedThisMonth()),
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
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTrips::route('/'),
            'create' => Pages\CreateTrip::route('/create'),
            'view' => Pages\ViewTrip::route('/{record}'),
            'edit' => Pages\EditTrip::route('/{record}/edit'),
        ];
    }
}
