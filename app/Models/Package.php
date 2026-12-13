<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Package extends Model
{
    use HasFactory;

    protected $fillable = [

        'category_id',

        'title',
        'slug',
        'destination',
        'image_path',
        'gallery',
        'price',
        'price_type',
        'nights',
        'child_pricing_tiers',
        'child_policy_note',
        'duration_text',
        'room_types',
        'description',
        'itinerary',
        'accommodations',
        'is_featured',
        'stars',
        'rating',
        'review_count',
        'has_aqua_park',
        'is_all_inclusive',
        'is_beachfront',
        'is_kids_friendly',
        'is_day_use',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'nights' => 'integer',
        'is_featured' => 'boolean',
        'title' => 'array',
        'destination' => 'array',
        'description' => 'array',
        'duration_text' => 'array',
        'child_pricing_tiers' => 'array',
        'child_policy_note' => 'array',
        'gallery' => 'array',
        'room_types' => 'array',
        'itinerary' => 'array',
        'accommodations' => 'array',
        'stars' => 'integer',
        'rating' => 'integer',
        'review_count' => 'integer',
        'has_aqua_park' => 'boolean',
        'is_all_inclusive' => 'boolean',
        'is_beachfront' => 'boolean',
        'is_kids_friendly' => 'boolean',
        'is_day_use' => 'boolean',
    ];

    /**
     * Get formatted price label for UI.
     */
    public function getFormattedPriceAttribute(): string
    {
        $formatted = number_format($this->price, 0) . ' EGP';

        return match ($this->price_type) {
            'per_night' => "{$formatted} / night",
            'per_person' => "{$formatted} / person",
            default => $formatted,
        };
    }


    /**
     * The lowest price a customer can book at: the cheapest hotel (for its
     * upcoming available dates, see PackageHotel::startingPriceFor()) when the
     * package has hotels, the package's own price otherwise.
     */
    public function startingPrice(): float
    {
        $departures = $this->hotels->contains(fn (PackageHotel $hotel) => $hotel->hasSeasons())
            ? ($this->relationLoaded('upcomingDepartures') ? $this->upcomingDepartures : $this->departures()->upcoming()->get())
            : collect();

        $hotelPrices = $this->hotels
            ->map(fn (PackageHotel $hotel) => $hotel->startingPriceFor($departures))
            ->filter(fn ($price) => $price !== null);

        return (float) ($hotelPrices->isNotEmpty() ? $hotelPrices->min() : $this->price);
    }

    /**
     * The base per-adult price for the whole trip (room upgrades excluded):
     * the chosen hotel's price for the trip date (its single-room price when
     * $single and the hotel offers one), or the package price when there's
     * no hotel — multiplied by nights when price_type is per_night.
     */
    public function adultBasePrice(?PackageHotel $hotel = null, ?CarbonInterface $date = null, bool $single = false): float
    {
        if ($hotel) {
            $price = ($single ? $hotel->singlePriceFor($date) : null) ?? $hotel->priceFor($date);
        } else {
            $price = (float) $this->price;
        }

        if ($this->price_type === 'per_night') {
            return $price * max(1, (int) $this->nights);
        }

        return $price;
    }

    /**
     * Room upgrade options for a booking: the chosen hotel's own room types,
     * or the package-level ones for a package without hotels.
     */
    public function roomTypesFor(?PackageHotel $hotel): array
    {
        return ($hotel ? $hotel->room_types : $this->room_types) ?? [];
    }

    /**
     * The total room-upgrade surcharge for the given room type (looked up in
     * roomTypesFor($hotel)): its extra_price is a per-night rate multiplied by
     * the package's number of nights — charged once for the whole booking, or
     * per adult when the room type is marked per_person (0 if not found).
     */
    public function roomUpgradeCost(?string $roomTypeName, ?PackageHotel $hotel = null, int $adults = 1): float
    {
        $room = collect($this->roomTypesFor($hotel))
            ->first(fn ($room) => t($room['name'] ?? null) === $roomTypeName);

        $cost = (float) ($room['extra_price'] ?? 0) * max(1, (int) $this->nights);

        return ! empty($room['per_person']) ? $cost * max(1, $adults) : $cost;
    }

    /**
     * The price for a single child of the given age, based on child_pricing_tiers
     * (ordered ascending by max_age; the first tier the child's age fits under applies).
     * A child older than every defined tier is charged the full adult price.
     */
    public function childPriceFor(int $age, float $adultPrice): float
    {
        $tiers = collect($this->child_pricing_tiers ?? [])->sortBy(fn ($tier) => (float) $tier['max_age']);

        $tier = $tiers->first(fn ($tier) => $age <= (float) $tier['max_age']);

        if (! $tier) {
            return $adultPrice;
        }

        return match ($tier['charge_type']) {
            'free' => 0.0,
            'percentage' => round($adultPrice * ((float) $tier['charge_value'] / 100), 2),
            'fixed' => (float) $tier['charge_value'],
            default => $adultPrice,
        };
    }

    /**
     * Estimated total for a booking: adults at the base per-person price
     * (the chosen hotel's price for the trip date, single or double/triple),
     * plus the chosen hotel's room upgrade (see roomUpgradeCost()), plus each
     * child priced individually via childPriceFor() off the double/triple
     * rate (children share a room), plus the chosen extras (see PackageExtra::costFor()).
     *
     * @param  iterable<PackageExtra>  $extras
     */
    public function estimateTotal(int $adults, array $childrenAges, ?string $roomTypeName, ?PackageHotel $hotel = null, iterable $extras = [], int $travellers = 1, ?CarbonInterface $date = null, bool $single = false): float
    {
        $adultPrice = $this->adultBasePrice($hotel, $date, $single);
        $sharedRoomPrice = $this->adultBasePrice($hotel, $date);
        $roomUpgrade = $this->roomUpgradeCost($roomTypeName, $hotel, $adults);

        $childrenTotal = collect($childrenAges)
            ->sum(fn ($age) => $this->childPriceFor((int) $age, $sharedRoomPrice));

        $extrasTotal = collect($extras)->sum(fn (PackageExtra $extra) => $extra->costFor($travellers));

        return round(($adults * $adultPrice) + $roomUpgrade + $childrenTotal + $extrasTotal, 2);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function hotels(): HasMany
    {
        return $this->hasMany(PackageHotel::class)->orderBy('sort_order');
    }

    public function extras(): HasMany
    {
        return $this->hasMany(PackageExtra::class)->orderBy('sort_order');
    }

    public function departures(): HasMany
    {
        return $this->hasMany(PackageDeparture::class)->orderBy('departure_date');
    }

    /**
     * Departures from today onwards, each with its booked_seats loaded.
     */
    public function upcomingDepartures(): HasMany
    {
        return $this->departures()->upcoming()->withBookedSeats();
    }

    /**
     * Sold out when the package sells dated trips and none of its upcoming
     * departures has a seat left. Packages without dates are never sold out.
     */
    public function isSoldOut(): bool
    {
        $departures = $this->upcomingDepartures;

        return $departures->isNotEmpty() && $departures->every(fn (PackageDeparture $departure) => $departure->isSoldOut());
    }

    /**
     * Scope for packages highlighted on the homepage.
     */
    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    /**
     * Scope for hotels that offer a day-use option.
     */
    public function scopeDayUse($query)
    {
        return $query->where('is_day_use', true);
    }
}
