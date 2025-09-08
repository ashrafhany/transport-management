<x-filament-panels::page>
    <form wire:submit="submit">
        {{ $this->form }}

        <div class="mt-4">
            <x-filament::button type="submit" class="w-full md:w-auto">
                Check Availability
            </x-filament::button>
        </div>
    </form>

    @if ($this->availableDrivers !== null && $this->availableVehicles !== null)
        <div class="mt-8 space-y-6">
            <div>
                <h2 class="text-xl font-bold mb-4">Available Drivers</h2>

                @if ($this->availableDrivers->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead>
                                <tr>
                                    <th class="px-6 py-3 bg-gray-50 dark:bg-gray-800 text-left">Name</th>
                                    <th class="px-6 py-3 bg-gray-50 dark:bg-gray-800 text-left">Company</th>
                                    <th class="px-6 py-3 bg-gray-50 dark:bg-gray-800 text-left">License Number</th>
                                    <th class="px-6 py-3 bg-gray-50 dark:bg-gray-800 text-left">Contact Number</th>
                                    <th class="px-6 py-3 bg-gray-50 dark:bg-gray-800 text-left">Email</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach ($this->availableDrivers as $driver)
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap">{{ $driver->name }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap">{{ $driver->company->name }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap">{{ $driver->license_number }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap">{{ $driver->contact_number }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap">{{ $driver->email }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="text-center p-6 bg-gray-50 dark:bg-gray-800 rounded-lg">
                        <h3 class="text-lg font-medium">No available drivers</h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Check different times or add more drivers to your fleet.</p>
                    </div>
                @endif
            </div>

            <div>
                <h2 class="text-xl font-bold mb-4">Available Vehicles</h2>

                @if ($this->availableVehicles->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead>
                                <tr>
                                    <th class="px-6 py-3 bg-gray-50 dark:bg-gray-800 text-left">License Plate</th>
                                    <th class="px-6 py-3 bg-gray-50 dark:bg-gray-800 text-left">Company</th>
                                    <th class="px-6 py-3 bg-gray-50 dark:bg-gray-800 text-left">Make</th>
                                    <th class="px-6 py-3 bg-gray-50 dark:bg-gray-800 text-left">Model</th>
                                    <th class="px-6 py-3 bg-gray-50 dark:bg-gray-800 text-left">Year</th>
                                    <th class="px-6 py-3 bg-gray-50 dark:bg-gray-800 text-left">Capacity</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach ($this->availableVehicles as $vehicle)
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap">{{ $vehicle->license_plate }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap">{{ $vehicle->company->name }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap">{{ $vehicle->make }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap">{{ $vehicle->model }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap">{{ $vehicle->year }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap">{{ $vehicle->capacity }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="text-center p-6 bg-gray-50 dark:bg-gray-800 rounded-lg">
                        <h3 class="text-lg font-medium">No available vehicles</h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Check different times or add more vehicles to your fleet.</p>
                    </div>
                @endif
            </div>
        </div>
    @endif
</x-filament-panels::page>
