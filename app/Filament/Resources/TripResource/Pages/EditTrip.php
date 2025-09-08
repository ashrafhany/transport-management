<?php

namespace App\Filament\Resources\TripResource\Pages;

use App\Filament\Resources\TripResource;
use App\Models\Trip;
use Filament\Resources\Pages\EditRecord;
use Filament\Actions;
use Illuminate\Validation\ValidationException;

class EditTrip extends EditRecord
{
    protected static string $resource = TripResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }

    /**
     * Handle validation before saving the record.
     *
     * @param array $data
     * @return array
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Update the model with the new data to check for overlaps
        $this->record->fill($data);

        if ($this->record->hasOverlappingTrips()) {
            throw ValidationException::withMessages([
                'data.driver_id' => 'The selected driver is already assigned to another trip during this time period.',
                'data.vehicle_id' => 'The selected vehicle is already assigned to another trip during this time period.',
            ]);
        }

        return $data;
    }
}
