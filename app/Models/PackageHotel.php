<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Pricing: `price` is the per-person rate in a double/triple room and
 * `single_price` the per-person rate when alone in a room (null = no single).
 * `seasons` ([{from, to, price, single_price, available}]) override both for
 * departures inside their date range; once a hotel has seasons, a departure
 * date that no season covers (or a season with available = false) means the
 * hotel can't be booked for that date — its price there is unknown.
 */
class PackageHotel extends Model
{
    public const OCCUPANCY_DOUBLE = 'double';

    public const OCCUPANCY_SINGLE = 'single';

    protected $fillable = [
        'package_id',
        'name',
        'description',
        'stars',
        'price',
        'single_price',
        'seasons',
        'room_types',
        'gallery',
        'sort_order',
    ];

    protected $casts = [
        'name' => 'array',
        'description' => 'array',
        'stars' => 'integer',
        'price' => 'decimal:2',
        'single_price' => 'decimal:2',
        'seasons' => 'array',
        'room_types' => 'array',
        'gallery' => 'array',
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

    public function hasSeasons(): bool
    {
        return ! empty($this->seasons);
    }

    /**
     * The first season whose [from, to] range contains $date (inclusive).
     */
    public function seasonFor(CarbonInterface $date): ?array
    {
        $day = $date->toDateString();

        return collect($this->seasons ?? [])->first(function ($season) use ($day) {
            if (empty($season['from']) || empty($season['to'])) {
                return false;
            }

            return Carbon::parse($season['from'])->toDateString() <= $day
                && Carbon::parse($season['to'])->toDateString() >= $day;
        });
    }

    /**
     * Whether the hotel can be booked for a trip leaving on $date
     * (always true without a date or without seasons).
     */
    public function isAvailableOn(?CarbonInterface $date): bool
    {
        if (! $date || ! $this->hasSeasons()) {
            return true;
        }

        $season = $this->seasonFor($date);

        return $season !== null && ($season['available'] ?? true) && isset($season['price']) && $season['price'] !== '';
    }

    /**
     * Per-person double/triple price for a trip leaving on $date.
     */
    public function priceFor(?CarbonInterface $date = null): float
    {
        $season = $date && $this->hasSeasons() ? $this->seasonFor($date) : null;

        return (float) ($season['price'] ?? $this->price);
    }

    /**
     * Per-person single-room price for a trip leaving on $date, or null when
     * a single room isn't offered then.
     */
    public function singlePriceFor(?CarbonInterface $date = null): ?float
    {
        if ($date && $this->hasSeasons()) {
            $season = $this->seasonFor($date);

            if ($season) {
                $single = $season['single_price'] ?? null;

                return $single === null || $single === '' ? null : (float) $single;
            }
        }

        return $this->single_price === null ? null : (float) $this->single_price;
    }

    /**
     * The cheapest double/triple price among the given departures the hotel
     * is available on — its base price when it has no seasons or there are
     * no departures, null when it isn't available on any of them.
     *
     * @param  iterable<PackageDeparture>  $departures
     */
    public function startingPriceFor(iterable $departures): ?float
    {
        $departures = collect($departures);

        if (! $this->hasSeasons() || $departures->isEmpty()) {
            return (float) $this->price;
        }

        return $departures
            ->filter(fn (PackageDeparture $departure) => $this->isAvailableOn($departure->departure_date))
            ->map(fn (PackageDeparture $departure) => $this->priceFor($departure->departure_date))
            ->min();
    }

    /**
     * Seasons that haven't ended yet, sorted by start date (for display).
     */
    public function upcomingSeasons(): array
    {
        $today = today()->toDateString();

        return collect($this->seasons ?? [])
            ->filter(fn ($season) => ! empty($season['to']) && Carbon::parse($season['to'])->toDateString() >= $today)
            ->sortBy('from')
            ->values()
            ->all();
    }

    /**
     * Pricing for every given departure, keyed by departure id — used by the
     * booking page JS so it can mirror priceFor()/singlePriceFor().
     *
     * @param  iterable<PackageDeparture>  $departures
     */
    public function pricingByDeparture(iterable $departures): array
    {
        return collect($departures)->mapWithKeys(fn (PackageDeparture $departure) => [
            $departure->id => [
                'available' => $this->isAvailableOn($departure->departure_date),
                'price' => $this->priceFor($departure->departure_date),
                'single_price' => $this->singlePriceFor($departure->departure_date),
            ],
        ])->all();
    }
}
