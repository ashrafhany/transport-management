<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'make',
        'model',
        'year',
        'license_plate',
        'capacity',
        'status',
        'last_maintenance_date',
    ];

    protected $casts = [
        'year' => 'integer',
        'capacity' => 'integer',
        'last_maintenance_date' => 'date',
    ];

    /**
     * The possible status values for a vehicle.
     */
    const STATUS_ACTIVE = 'active';
    const STATUS_MAINTENANCE = 'maintenance';
    const STATUS_OUT_OF_SERVICE = 'out_of_service';

    /**
     * Get the company that the vehicle belongs to.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Get all trips associated with the vehicle.
     */
    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class);
    }

    /**
     * Check if the vehicle is available for a specific time range.
     *
     * @param \DateTime $startTime
     * @param \DateTime $endTime
     * @return bool
     */
    public function isAvailable(\DateTime $startTime, \DateTime $endTime): bool
    {
        // First check if the vehicle is in a status that allows it to be scheduled
        if ($this->status !== self::STATUS_ACTIVE) {
            return false;
        }

        $overlappingTrips = $this->trips()
            ->where(function ($query) use ($startTime, $endTime) {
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
            })
            ->count();

        return $overlappingTrips === 0;
    }
}
