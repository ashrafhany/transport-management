<?php

namespace App\Filament\Resources\TripResource\Pages;

use App\Filament\Resources\TripResource;
use App\Models\Trip;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateTrip extends CreateRecord
{
    protected static string $resource = TripResource::class;

    /**
     * Handle validation before creating the record.
     *
     * @param array $data
     * @return array
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Create a temporary Trip model to check for overlaps
        $trip = new Trip($data);

        if ($trip->hasOverlappingTrips()) {
            throw ValidationException::withMessages([
                'data.driver_id' => 'The selected driver is already assigned to another trip during this time period.',
                'data.vehicle_id' => 'The selected vehicle is already assigned to another trip during this time period.',
            ]);
        }

        return $data;
    }
}
