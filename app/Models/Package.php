<?php

namespace App\Models;

use Carbon\Carbon;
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
        'hotel_gallery',
        'price',
        'price_type',
        'nights',
        'child_pricing_tiers',
        'child_policy_note',
        'duration_text',
        'schedules',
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
        'hotel_gallery' => 'array',
        'schedules' => 'array',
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
     * Bilingual labels for the days used in recurring schedules.
     */
    public const DAY_LABELS = [
        'sunday' => ['ar' => 'الأحد', 'en' => 'Sunday'],
        'monday' => ['ar' => 'الإثنين', 'en' => 'Monday'],
        'tuesday' => ['ar' => 'الثلاثاء', 'en' => 'Tuesday'],
        'wednesday' => ['ar' => 'الأربعاء', 'en' => 'Wednesday'],
        'thursday' => ['ar' => 'الخميس', 'en' => 'Thursday'],
        'friday' => ['ar' => 'الجمعة', 'en' => 'Friday'],
        'saturday' => ['ar' => 'السبت', 'en' => 'Saturday'],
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
     * The base per-adult price for the whole trip (room upgrades excluded):
     * the package price, multiplied by nights when price_type is per_night,
     * or the flat per-person price as-is otherwise.
     */
    public function adultBasePrice(): float
    {
        $price = (float) $this->price;

        if ($this->price_type === 'per_night') {
            return $price * max(1, (int) $this->nights);
        }

        return $price;
    }

    /**
     * The total room-upgrade surcharge for the given room type: its
     * extra_price is a per-night rate for the room itself, multiplied by the
     * package's number of nights, charged once for the whole booking —
     * not per adult (0 if the room type isn't found).
     */
    public function roomUpgradeCost(?string $roomTypeName): float
    {
        $extraPrice = collect($this->room_types ?? [])
            ->first(fn ($room) => t($room['name'] ?? null) === $roomTypeName)['extra_price'] ?? 0;

        return (float) $extraPrice * max(1, (int) $this->nights);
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
     * Estimated total for a booking: adults at the base per-person price,
     * plus the room upgrade charged once for the whole stay (not per adult),
     * plus each child priced individually via childPriceFor().
     */
    public function estimateTotal(int $adults, array $childrenAges, ?string $roomTypeName): float
    {
        $adultPrice = $this->adultBasePrice();
        $roomUpgrade = $this->roomUpgradeCost($roomTypeName);

        $childrenTotal = collect($childrenAges)
            ->sum(fn ($age) => $this->childPriceFor((int) $age, $adultPrice));

        return round(($adults * $adultPrice) + $roomUpgrade + $childrenTotal, 2);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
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

    /**
     * Recurring weekly schedules with their next occurrence and a run of upcoming dates,
     * computed live from today rather than stored, so they never go stale.
     */
    public function upcomingSchedules(): array
    {
        return collect($this->schedules ?? [])
            ->filter(fn ($schedule) => ! empty($schedule['day']) && array_key_exists($schedule['day'], self::DAY_LABELS))
            ->map(function ($schedule) {
                $next = Carbon::parse('next ' . $schedule['day']);

                return [
                    'day' => $schedule['day'],
                    'day_label' => self::DAY_LABELS[$schedule['day']],
                    'duration_text' => $schedule['duration_text'] ?? null,
                    'next_date' => $next,
                    'dates' => collect(range(0, 12))->map(fn ($i) => $next->copy()->addWeeks($i)),
                ];
            })
            ->values()
            ->all();
    }
}
