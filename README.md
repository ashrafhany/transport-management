# Transport Management System

This is a transportation management application built with Laravel 11 and Filament 3, which allows companies to manage their drivers, vehicles, and trips efficiently.

## Features

- **UI Customization**: Custom theme, modern look and feel, activity info in top navigation
- **Data & Relationships**: Comprehensive data model with proper Eloquent relationships
- **Business Logic**: Prevents double-booking of drivers and vehicles with overlapping trip validation
- **Dashboard & KPIs**: Real-time analytics of active trips, available resources, and completed trips
- **Custom Availability Checker**: Search for available drivers and vehicles in a specific time range
- **Performance Optimizations**: Eager loading relationships to prevent N+1 queries, caching for KPIs

## Setup Instructions

### Prerequisites

- PHP 8.2+
- Composer
- A database (MySQL, PostgreSQL, or SQLite)
- Node.js and NPM (for frontend assets)

### Installation

1. Clone the repository
   ```
   git clone <repository-url>
   cd transport-management
   ```

2. Install PHP dependencies
   ```
   composer install
   ```

3. Create and configure the environment file
   ```
   cp .env.example .env
   php artisan key:generate
   ```

4. Configure your database connection in the `.env` file

5. Run migrations and seed the database
   ```
   php artisan migrate --seed
   ```

6. Start the development server
   ```
   php artisan serve
   ```

7. Access the application at `http://localhost:8000/admin`
   - Default login: `admin@example.com`
   - Default password: `password`

## Key Design Decisions

### Overlapping Trip Validation

To prevent double-booking of drivers and vehicles, the application implements a comprehensive validation system:

- **Database Level**: The `Trip` model includes a `hasOverlappingTrips()` method that checks for conflicts before saving.
- **Application Level**: The Filament resources enforce these validations when creating or editing trips.
- **Definition of Overlap**: A trip overlaps with another if any part of its time range intersects with the existing trip. This includes:
  - Trip starting during another trip
  - Trip ending during another trip
  - Trip encompassing another trip entirely

This validation is implemented using the following SQL conditions:
```php
$query->where(function ($q) use ($startTime, $endTime) {
    // Trip starts during the requested period
    $q->where('start_time', '>=', $startTime)
      ->where('start_time', '<', $endTime);
})->orWhere(function ($q) use ($startTime, $endTime) {
    // Trip ends during the requested period
    $q->where('end_time', '>', $startTime)
      ->where('end_time', '<=', $endTime);
})->orWhere(function ($q) use ($startTime, $endTime) {
    // Trip encompasses the entire requested period
    $q->where('start_time', '<=', $startTime)
      ->where('end_time', '>=', $endTime);
});
```

### Query Optimization

To maintain performance with large datasets, several optimizations were implemented:

1. **Eager Loading**: All relationships are eager-loaded when needed to prevent N+1 query issues.
   ```php
   $trips = Trip::with(['driver', 'vehicle', 'company'])->get();
   ```

2. **Caching**: KPIs and frequently accessed data are cached to reduce database load.
   ```php
   $activeTripsCount = Cache::remember('active_trips_count', 600, function () {
       return Trip::inProgress()->count();
   });
   ```

3. **Indexing**: Database indexes are defined on frequently queried columns (driver_id, vehicle_id, start_time, end_time, status).

4. **Query Scope Methods**: Models include scope methods to encapsulate common queries like `inProgress()` and `completedThisMonth()`.

### UI/UX Decisions

1. **Navigation Badge**: Active trips count is displayed as a badge on the Trips navigation item.
2. **Dashboard KPIs**: Cards showing key metrics with appropriate icons and colors.
3. **Availability Checker**: Interactive form that allows selecting a time range and viewing available resources.
4. **Form Layout**: Organized with sections and multi-column layouts for better readability.
5. **Resource Relationships**: Related data is accessible through tabs on each resource page.

## Assumptions Made

1. **Trip Duration**: Trips have explicit start and end times defined by the user.
2. **Vehicle Status**: Vehicles can be in one of three states: Active, Maintenance, or Out of Service. Only active vehicles can be scheduled for trips.
3. **Driver Availability**: Drivers are considered available if they don't have any trips scheduled for the requested time period.
4. **Driver-Vehicle Relationship**: Drivers are not permanently assigned to specific vehicles. Any driver can operate any vehicle within the same company.
5. **Company Structure**: All resources (drivers, vehicles, trips) belong to a company. This enables multi-company support in a single system.

## Testing

This application includes comprehensive tests using Pest PHP:

```
php artisan test
```

Tests cover:
- Business logic (overlap validation)
- Availability checking
- Caching functionality
- Resource relationships

## Future Improvements

- Implement notification system for upcoming trips
- Add trip status transitions with validation rules
- Create a mobile-friendly driver app for viewing assigned trips
- Implement geolocation tracking for active trips
- Add reporting features for fleet utilization and driver performance

## License

This project is licensed under the MIT License.
