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
        'description',
        'accommodation_details',
        'is_featured',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_featured' => 'boolean',
        'gallery' => 'array',
        'schedules' => 'array',
    ];

    /**
     * Arabic labels for the days used in recurring schedules.
     */
    public const DAY_LABELS = [
        'sunday' => 'الأحد',
        'monday' => 'الإثنين',
        'tuesday' => 'الثلاثاء',
        'wednesday' => 'الأربعاء',
        'thursday' => 'الخميس',
        'friday' => 'الجمعة',
        'saturday' => 'السبت',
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
