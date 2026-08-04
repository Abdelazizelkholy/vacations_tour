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
        'price',
        'price_type',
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
        'is_featured' => 'boolean',
        'title' => 'array',
        'destination' => 'array',
        'description' => 'array',
        'duration_text' => 'array',
        'gallery' => 'array',
        'schedules' => 'array',
        'room_types' => 'array',
        'itinerary' => 'array',
        'accommodations' => 'array',
        'stars' => 'integer',
        'rating' => 'decimal:1',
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
