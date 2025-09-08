<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DriverResource\Pages;
use App\Filament\Resources\DriverResource\RelationManagers;
use App\Models\Driver;
use App\Models\Trip;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class DriverResource extends Resource
{
    protected static ?string $model = Driver::class;

    protected static ?string $navigationIcon = 'heroicon-o-user';

    protected static ?string $navigationGroup = 'Transportation';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Driver Information')
                    ->schema([
                        Forms\Components\Select::make('company_id')
                            ->relationship('company', 'name')
                            ->required()
                            ->searchable()
                            ->preload(),
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('license_number')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('contact_number')
                            ->tel()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('email')
                            ->email()
                            ->maxLength(255),
                        Forms\Components\DatePicker::make('date_of_birth')
                            ->maxDate(now()->subYears(18)),
                        Forms\Components\DatePicker::make('license_expiry_date')
                            ->minDate(now()),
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
                Tables\Columns\TextColumn::make('name')
                    ->searchable(),
                Tables\Columns\TextColumn::make('license_number')
                    ->searchable(),
                Tables\Columns\TextColumn::make('license_expiry_date')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('trips_count')
                    ->counts('trips')
                    ->label('Total Trips'),
                Tables\Columns\IconColumn::make('availability')
                    ->label('Available Now')
                    ->boolean()
                    ->getStateUsing(function (Driver $record): bool {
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
                Tables\Filters\Filter::make('available_now')
                    ->label('Available Now')
                    ->query(function (Builder $query): Builder {
                        $now = now();
                        $oneHourLater = $now->copy()->addHour();

                        return $query->whereDoesntHave('trips', function (Builder $query) use ($now, $oneHourLater) {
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
            'index' => Pages\ListDrivers::route('/'),
            'create' => Pages\CreateDriver::route('/create'),
            'view' => Pages\ViewDriver::route('/{record}'),
            'edit' => Pages\EditDriver::route('/{record}/edit'),
        ];
    }
}
