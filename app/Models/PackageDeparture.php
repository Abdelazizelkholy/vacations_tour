<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A single dated trip with a fixed number of seats. Seats are never
 * decremented in storage — what's left is always seats minus the travellers
 * on its non-cancelled bookings, so cancelling a booking frees its seats.
 */
class PackageDeparture extends Model
{
    protected $fillable = [
        'package_id',
        'departure_date',
        'return_date',
        'seats',
        'sort_order',
    ];

    protected $casts = [
        'departure_date' => 'date',
        'return_date' => 'date',
        'seats' => 'integer',
        'sort_order' => 'integer',
    ];

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->whereDate('departure_date', '>=', today());
    }

    /**
     * Adds a `booked_seats` column (travellers on non-cancelled bookings)
     * so listing many departures doesn't run a query per row.
     */
    public function scopeWithBookedSeats(Builder $query): Builder
    {
        return $query->addSelect([
            'booked_seats' => Booking::query()
                ->selectRaw('COALESCE(SUM('.Booking::TRAVELLERS_SQL.'), 0)')
                ->whereColumn('bookings.package_departure_id', 'package_departures.id')
                ->where('status', '!=', 'cancelled'),
        ]);
    }

    public function bookedSeats(): int
    {
        if (array_key_exists('booked_seats', $this->attributes)) {
            return (int) $this->attributes['booked_seats'];
        }

        return (int) $this->bookings()
            ->where('status', '!=', 'cancelled')
            ->selectRaw('COALESCE(SUM('.Booking::TRAVELLERS_SQL.'), 0) as total')
            ->value('total');
    }

    public function remainingSeats(): int
    {
        return max(0, $this->seats - $this->bookedSeats());
    }

    public function isSoldOut(): bool
    {
        return $this->remainingSeats() === 0;
    }
}
