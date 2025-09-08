<?php

namespace App\Filament\Resources\DriverResource\RelationManagers;

use App\Models\Trip;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class TripsRelationManager extends RelationManager
{
    protected static string $relationship = 'trips';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Trip Information')
                    ->schema([
                        Forms\Components\Select::make('company_id')
                            ->relationship('company', 'name')
                            ->required()
                            ->searchable()
                            ->preload(),
                        Forms\Components\Select::make('vehicle_id')
                            ->relationship('vehicle', 'license_plate')
                            ->required()
                            ->searchable()
                            ->preload(),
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
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->sortable(),
                Tables\Columns\TextColumn::make('company.name')
                    ->searchable(),
                Tables\Columns\TextColumn::make('vehicle.license_plate')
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
            ])
            ->filters([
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
