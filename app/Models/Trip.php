<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Trip extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'driver_id',
        'vehicle_id',
        'start_time',
        'end_time',
        'origin',
        'destination',
        'status',
        'notes',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
    ];

    /**
     * The possible status values for a trip.
     */
    const STATUS_SCHEDULED = 'scheduled';
    const STATUS_IN_PROGRESS = 'in_progress';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';

    /**
     * Get the company that the trip belongs to.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Get the driver assigned to the trip.
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    /**
     * Get the vehicle assigned to the trip.
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * Scope a query to only include active trips (scheduled or in progress).
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeActive($query)
    {
        return $query->whereIn('status', [self::STATUS_SCHEDULED, self::STATUS_IN_PROGRESS]);
    }

    /**
     * Scope a query to only include trips that are currently in progress.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeInProgress($query)
    {
        $now = now();
        return $query->where('status', self::STATUS_IN_PROGRESS)
            ->orWhere(function ($query) use ($now) {
                $query->where('status', self::STATUS_SCHEDULED)
                    ->where('start_time', '<=', $now)
                    ->where('end_time', '>=', $now);
            });
    }

    /**
     * Scope a query to only include completed trips.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    /**
     * Scope a query to only include trips completed this month.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeCompletedThisMonth($query)
    {
        return $query->where('status', self::STATUS_COMPLETED)
            ->whereMonth('end_time', now()->month)
            ->whereYear('end_time', now()->year);
    }

    /**
     * Check if this trip overlaps with other trips for the same driver or vehicle.
     *
     * @return bool
     */
    public function hasOverlappingTrips(): bool
    {
        // Check for overlapping driver trips
        $driverOverlaps = Trip::where('driver_id', $this->driver_id)
            ->where('id', '!=', $this->id) // Exclude this trip if it's already saved
            ->where(function ($query) {
                $query->where(function ($q) {
                    // Trip starts during this trip
                    $q->where('start_time', '>=', $this->start_time)
                      ->where('start_time', '<', $this->end_time);
                })->orWhere(function ($q) {
                    // Trip ends during this trip
                    $q->where('end_time', '>', $this->start_time)
                      ->where('end_time', '<=', $this->end_time);
                })->orWhere(function ($q) {
                    // Trip encompasses this entire trip
                    $q->where('start_time', '<=', $this->start_time)
                      ->where('end_time', '>=', $this->end_time);
                });
            })
            ->whereNotIn('status', [self::STATUS_CANCELLED]) // Ignore cancelled trips
            ->exists();

        if ($driverOverlaps) {
            return true;
        }

        // Check for overlapping vehicle trips
        $vehicleOverlaps = Trip::where('vehicle_id', $this->vehicle_id)
            ->where('id', '!=', $this->id) // Exclude this trip if it's already saved
            ->where(function ($query) {
                $query->where(function ($q) {
                    // Trip starts during this trip
                    $q->where('start_time', '>=', $this->start_time)
                      ->where('start_time', '<', $this->end_time);
                })->orWhere(function ($q) {
                    // Trip ends during this trip
                    $q->where('end_time', '>', $this->start_time)
                      ->where('end_time', '<=', $this->end_time);
                })->orWhere(function ($q) {
                    // Trip encompasses this entire trip
                    $q->where('start_time', '<=', $this->start_time)
                      ->where('end_time', '>=', $this->end_time);
                });
            })
            ->whereNotIn('status', [self::STATUS_CANCELLED]) // Ignore cancelled trips
            ->exists();

        return $vehicleOverlaps;
    }
}
