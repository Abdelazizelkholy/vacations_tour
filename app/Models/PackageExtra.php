<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An optional add-on the customer can tick when booking (e.g. a safari or
 * airport transfer). Charged once per booking, or once per traveller.
 */
class PackageExtra extends Model
{
    public const CHARGE_PER_BOOKING = 'per_booking';

    public const CHARGE_PER_PERSON = 'per_person';

    protected $fillable = [
        'package_id',
        'title',
        'description',
        'price',
        'charge_type',
        'image',
        'sort_order',
    ];

    protected $casts = [
        'title' => 'array',
        'description' => 'array',
        'price' => 'decimal:2',
        'sort_order' => 'integer',
    ];

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function isPerPerson(): bool
    {
        return $this->charge_type === self::CHARGE_PER_PERSON;
    }

    /**
     * What this extra adds to a booking with the given number of travellers.
     */
    public function costFor(int $travellers): float
    {
        return round((float) $this->price * ($this->isPerPerson() ? max(1, $travellers) : 1), 2);
    }
}
