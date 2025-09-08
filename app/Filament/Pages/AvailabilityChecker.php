<?php

namespace App\Filament\Pages;

use App\Models\Driver;
use App\Models\Trip;
use App\Models\Vehicle;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class AvailabilityChecker extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-calendar';

    protected static ?string $navigationGroup = 'Transportation';

    protected static ?string $title = 'Availability Checker';

    protected static string $view = 'filament.pages.availability-checker';

    public ?array $data = [];

    public ?Collection $availableDrivers = null;

    public ?Collection $availableVehicles = null;

    public function mount(): void
    {
        $this->form->fill([
            'date' => now()->format('Y-m-d'),
            'start_time' => now()->format('H:i'),
            'end_time' => now()->addHours(2)->format('H:i'),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Select Time Range')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                DatePicker::make('date')
                                    ->required()
                                    ->minDate(now())
                                    ->default(now()),
                                TimePicker::make('start_time')
                                    ->required()
                                    ->seconds(false),
                                TimePicker::make('end_time')
                                    ->required()
                                    ->seconds(false)
                                    ->after('start_time'),
                            ]),
                    ])
                    ->columns(1)
            ])
            ->statePath('data');
    }

    public function submit(): void
    {
        $data = $this->form->getState();

        $startDateTime = Carbon::parse($data['date'] . ' ' . $data['start_time']);
        $endDateTime = Carbon::parse($data['date'] . ' ' . $data['end_time']);

        // Get available drivers
        $this->availableDrivers = Driver::whereDoesntHave('trips', function (Builder $query) use ($startDateTime, $endDateTime) {
            $query->where(function ($q) use ($startDateTime, $endDateTime) {
                $q->where(function ($q) use ($startDateTime, $endDateTime) {
                    $q->where('start_time', '>=', $startDateTime)
                      ->where('start_time', '<', $endDateTime);
                })->orWhere(function ($q) use ($startDateTime, $endDateTime) {
                    $q->where('end_time', '>', $startDateTime)
                      ->where('end_time', '<=', $endDateTime);
                })->orWhere(function ($q) use ($startDateTime, $endDateTime) {
                    $q->where('start_time', '<=', $startDateTime)
                      ->where('end_time', '>=', $endDateTime);
                });
            })->whereNotIn('status', [Trip::STATUS_CANCELLED]);
        })->with('company')->get();

        // Get available vehicles
        $this->availableVehicles = Vehicle::where('status', Vehicle::STATUS_ACTIVE)
            ->whereDoesntHave('trips', function (Builder $query) use ($startDateTime, $endDateTime) {
                $query->where(function ($q) use ($startDateTime, $endDateTime) {
                    $q->where(function ($q) use ($startDateTime, $endDateTime) {
                        $q->where('start_time', '>=', $startDateTime)
                          ->where('start_time', '<', $endDateTime);
                    })->orWhere(function ($q) use ($startDateTime, $endDateTime) {
                        $q->where('end_time', '>', $startDateTime)
                          ->where('end_time', '<=', $endDateTime);
                    })->orWhere(function ($q) use ($startDateTime, $endDateTime) {
                        $q->where('start_time', '<=', $startDateTime)
                          ->where('end_time', '>=', $endDateTime);
                    });
                })->whereNotIn('status', [Trip::STATUS_CANCELLED]);
            })->with('company')->get();
    }
}
